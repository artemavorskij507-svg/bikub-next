<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemption;
use App\Models\RewardPointRedemptionAllocation;
use App\Models\RewardProgramPolicyVersion;
use App\Services\Finance\AcceptedQuoteAllocationSnapshotService;
use Illuminate\Support\Facades\DB;

final class RewardGrantRedemptionService
{
    public function __construct(
        private readonly RewardProgramPolicyResolver $policies,
        private readonly AcceptedQuoteAllocationSnapshotService $snapshots,
        private readonly RewardSafetyOperationGate $safety,
    ) {}

    /** @return array{ok:bool,reason?:string,redemption?:RewardPointRedemption,created?:bool} */
    public function reserve(Order $order, int $requestedPoints): array
    {
        if ($requestedPoints <= 0) {
            return ['ok' => false, 'reason' => 'invalid_requested_points'];
        }
        $key = 'grant-redemption:order:'.(int) $order->id;
        $existing = RewardPointRedemption::where('reservation_key', $key)->first();
        if ($existing) {
            return $this->existingReservationResult($existing, $requestedPoints);
        }

        return DB::transaction(function () use ($order, $requestedPoints, $key): array {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder || ! $lockedOrder->customer_id) {
                return ['ok' => false, 'reason' => 'customer_missing'];
            }
            if ($existing = RewardPointRedemption::where('reservation_key', $key)->lockForUpdate()->first()) {
                return $this->existingReservationResult($existing, $requestedPoints);
            }
            $resolved = $this->policies->resolve();
            if (($resolved['source'] ?? null) !== 'database_policy' || ! ($resolved['policy'] ?? null) instanceof RewardProgramPolicyVersion) {
                return ['ok' => false, 'reason' => 'no_active_policy'];
            }
            $policy = $resolved['policy'];
            $rules = $policy->rules;
            if (! is_array($rules) || ($rules['program_enabled'] ?? null) !== true) {
                return ['ok' => false, 'reason' => 'program_disabled'];
            }
            if (($rules['redemption_enabled'] ?? null) !== true) {
                return ['ok' => false, 'reason' => 'redemption_disabled'];
            }
            $gate = $this->safety->check(
                $policy,
                'new_redemption_reservations',
                (int) $lockedOrder->customer_id,
            );
            if (! $gate['ok']) {
                return ['ok' => false, 'reason' => $gate['reason']];
            }
            $rate = $rules['points_per_nok_redemption'] ?? null;
            $percent = $rules['maximum_redemption_percent'] ?? null;
            if (! is_int($rate) || $rate <= 0 || ! is_int($percent) || $percent <= 0 || $percent > 100) {
                return ['ok' => false, 'reason' => 'invalid_policy_snapshot_rules'];
            }
            $quote = $lockedOrder->latestPriceQuote();
            if (! $quote instanceof OrderPriceQuote) {
                return ['ok' => false, 'reason' => 'trusted_snapshot_missing'];
            }
            try {
                $trusted = $this->snapshots->resolveTrustedForAcceptedQuote($lockedOrder, $quote);
            } catch (\Throwable) {
                return ['ok' => false, 'reason' => 'trusted_snapshot_malformed'];
            }
            if (! ($trusted['ok'] ?? false)) {
                return ['ok' => false, 'reason' => $trusted['reason'] ?? 'trusted_snapshot_missing'];
            }
            $snapshot = $trusted['snapshot'];
            $eligible = $snapshot->eligible_bikube_owned_amount_ore;
            if (! is_int($eligible) || $eligible < 0) {
                return ['ok' => false, 'reason' => 'trusted_snapshot_malformed'];
            }
            $capOre = intdiv($eligible * $percent, 100);
            $maxPoints = intdiv($capOre, 100) * $rate;
            $balance = RewardLoyaltyBalance::where('user_id', $lockedOrder->customer_id)->lockForUpdate()->first();
            if (! $balance) {
                return ['ok' => false, 'reason' => 'balance_missing'];
            }
            $usable = min($requestedPoints, $maxPoints, (int) $balance->points_balance);
            $allocated = intdiv($usable, $rate) * $rate;
            if ($allocated <= 0) {
                return ['ok' => false, 'reason' => 'zero_usable_points'];
            }
            $grants = RewardCompletedOrderGrant::where('user_id', $lockedOrder->customer_id)->where('state', RewardCompletedOrderGrant::STATE_AVAILABLE)->where('points_remaining', '>', 0)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderByRaw('CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END')->orderBy('expires_at')->orderBy('available_at')->orderBy('id')->lockForUpdate()->get();
            if ((int) $grants->sum('points_remaining') < $allocated) {
                return ['ok' => false, 'reason' => 'insufficient_grant_points'];
            }
            $valueOre = intdiv($allocated, $rate) * 100;
            $policySnapshot = $policy->auditState();
            $checksum = hash('sha256', json_encode(['order_id' => (int) $lockedOrder->id, 'user_id' => (int) $lockedOrder->customer_id, 'policy_version_id' => (int) $policy->id, 'snapshot_id' => (int) $snapshot->id, 'requested_points' => $requestedPoints, 'allocated_points' => $allocated, 'value_ore' => $valueOre, 'rate' => $rate], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $redemption = RewardPointRedemption::create(['user_id' => $lockedOrder->customer_id, 'order_id' => $lockedOrder->id, 'quote_id' => $quote->id, 'benefit_key' => 'policy_grant_redemption', 'status' => 'reserved', 'points_cost' => $allocated, 'eligible_subtotal_ore' => $eligible, 'benefit_ore' => $valueOre, 'policy_snapshot' => $policySnapshot, 'reservation_key' => $key, 'reserved_at' => now(), 'policy_version_id' => $policy->id, 'accepted_quote_snapshot_id' => $snapshot->id, 'requested_points' => $requestedPoints, 'allocated_points' => $allocated, 'redemption_value_ore' => $valueOre, 'points_per_nok_redemption' => $rate, 'allocation_checksum' => $checksum, 'frozen_policy_snapshot' => $policySnapshot, 'transition_reason' => 'reserved']);
            $remaining = $allocated;
            $sequence = 1;
            $checksumParts = [];
            foreach ($grants as $grant) {
                if ($remaining === 0) {
                    break;
                } $take = min($remaining, (int) $grant->points_remaining);
                $grant->points_remaining -= $take;
                $grant->points_redeemed += $take;
                $grant->save();
                RewardPointRedemptionAllocation::create(['reward_point_redemption_id' => $redemption->id, 'reward_completed_order_grant_id' => $grant->id, 'points_allocated' => $take, 'sequence' => $sequence, 'allocation_key' => 'grant-redemption-allocation:'.$redemption->id.':'.$sequence]);
                $checksumParts[] = [(int) $grant->id, $take];
                $remaining -= $take;
                $sequence++;
            }
            $expected = hash('sha256', json_encode(['redemption' => $checksum, 'allocations' => $checksumParts], JSON_THROW_ON_ERROR));
            DB::table($redemption->getTable())->where('id', $redemption->id)->update(['allocation_checksum' => $expected]);
            $redemption->refresh();
            $balance->points_balance -= $allocated;
            $balance->points_pending += $allocated;
            $balance->saveQuietly();
            RewardPointLedger::firstOrCreate(['idempotency_key' => 'grant-redemption-reserve:'.$redemption->id], ['user_id' => $redemption->user_id, 'entry_type' => 'reserve', 'points_delta' => -$allocated, 'balance_after' => $balance->points_balance, 'source_type' => 'grant_redemption', 'source_id' => $redemption->id, 'reason' => 'Policy grant redemption reserved.', 'metadata' => ['allocation_checksum' => $expected]]);

            return ['ok' => true, 'redemption' => $redemption->refresh(), 'created' => true];
        }, 3);
    }

    public function release(RewardPointRedemption $redemption): RewardPointRedemption
    {
        return DB::transaction(function () use ($redemption) {
            $candidate = RewardPointRedemption::whereKey($redemption->id)->firstOrFail();
            if ($candidate->status === 'released') {
                return $candidate;
            }
            if ($candidate->status !== 'reserved') {
                throw new \DomainException('illegal_transition:'.$candidate->status.'→released');
            }
            $this->guardRedemption($candidate, 'reserved_redemption_release');
            $r = RewardPointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();
            if ($r->status === 'released') {
                return $r;
            } if ($r->status !== 'reserved') {
                throw new \DomainException('illegal_transition:'.$r->status.'→released');
            }
            $balance = RewardLoyaltyBalance::where('user_id', $r->user_id)->lockForUpdate()->firstOrFail();
            $allocations = RewardPointRedemptionAllocation::where('reward_point_redemption_id', $r->id)->orderBy('sequence')->lockForUpdate()->get();
            $this->verifyChecksum($r, $allocations);
            $restored = 0;
            $expired = 0;
            foreach ($allocations as $a) {
                $g = RewardCompletedOrderGrant::whereKey($a->reward_completed_order_grant_id)->lockForUpdate()->firstOrFail();
                if ($g->points_redeemed < $a->points_allocated) {
                    throw new \DomainException('grant_allocation_inconsistent');
                }
                $g->points_redeemed -= $a->points_allocated;
                if ($g->expires_at !== null && ! $g->expires_at->isFuture()) {
                    $g->points_expired += $a->points_allocated;
                    $expired += $a->points_allocated;
                    if ($g->points_redeemed === 0) {
                        $g->state = RewardCompletedOrderGrant::STATE_EXPIRED;
                        $g->expired_at ??= now();
                    }
                } else {
                    $g->points_remaining += $a->points_allocated;
                    $restored += $a->points_allocated;
                }
                $g->save();
            }
            if ($balance->points_pending < $r->allocated_points) {
                throw new \DomainException('reserved_balance_inconsistent');
            }
            $balance->points_pending -= $r->allocated_points;
            $balance->points_balance += $restored;
            $balance->points_expired += $expired;
            $balance->saveQuietly();
            RewardPointLedger::firstOrCreate(['idempotency_key' => 'grant-redemption-release:'.$r->id], ['user_id' => $r->user_id, 'entry_type' => 'release', 'points_delta' => $restored, 'balance_after' => $balance->points_balance, 'source_type' => 'grant_redemption', 'source_id' => $r->id, 'reason' => 'Policy grant redemption released.', 'metadata' => ['allocation_checksum' => $r->allocation_checksum, 'restored_points' => $restored, 'expired_points' => $expired]]);
            $r->status = 'released';
            $r->released_at = now();
            $r->transition_reason = 'released';
            $r->save();

            return $r->refresh();
        }, 3);
    }

    public function spend(RewardPointRedemption $redemption): RewardPointRedemption
    {
        return DB::transaction(function () use ($redemption) {
            $candidate = RewardPointRedemption::whereKey($redemption->id)->firstOrFail();
            if ($candidate->status === 'spent') {
                return $candidate;
            }
            if ($candidate->status !== 'reserved') {
                throw new \DomainException('illegal_transition:'.$candidate->status.'→spent');
            }
            $this->guardRedemption($candidate, 'reserved_redemption_spend');
            $r = RewardPointRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();
            if ($r->status === 'spent') {
                return $r;
            } if ($r->status !== 'reserved') {
                throw new \DomainException('illegal_transition:'.$r->status.'→spent');
            } $b = RewardLoyaltyBalance::where('user_id', $r->user_id)->lockForUpdate()->firstOrFail();
            $allocs = RewardPointRedemptionAllocation::where('reward_point_redemption_id', $r->id)->orderBy('sequence')->get();
            $this->verifyChecksum($r, $allocs);
            if ($b->points_pending < $r->allocated_points) {
                throw new \DomainException('reserved_balance_inconsistent');
            } $b->points_pending -= $r->allocated_points;
            $b->points_lifetime_spent += $r->allocated_points;
            $b->saveQuietly();
            foreach ($allocs as $allocation) {
                $grant = RewardCompletedOrderGrant::whereKey($allocation->reward_completed_order_grant_id)->lockForUpdate()->firstOrFail();
                if ($grant->expires_at !== null && ! $grant->expires_at->isFuture() && $grant->points_remaining === 0) {
                    $grant->state = RewardCompletedOrderGrant::STATE_EXPIRED;
                    $grant->expired_at ??= now();
                    $grant->save();
                }
            } $key = 'grant-redemption-spend:'.$r->id;
            $ledger = RewardPointLedger::firstOrCreate(['idempotency_key' => $key], ['user_id' => $r->user_id, 'entry_type' => 'spend', 'points_delta' => 0, 'balance_after' => $b->points_balance, 'source_type' => 'grant_redemption', 'source_id' => $r->id, 'reason' => 'Policy grant redemption finalized.', 'metadata' => ['allocated_points' => $r->allocated_points, 'allocation_checksum' => $r->allocation_checksum]]);
            $r->status = 'spent';
            $r->spend_key = $key;
            $r->spend_ledger_id = $ledger->id;
            $r->spent_at = now();
            $r->transition_reason = 'spent';
            $r->save();

            return $r->refresh();
        }, 3);
    }

    private function guardRedemption(RewardPointRedemption $redemption, string $operation): void
    {
        $policy = RewardProgramPolicyVersion::query()->find($redemption->policy_version_id);
        if (! $policy) {
            throw new \DomainException('reward_safety_denied:safety_policy_missing');
        }
        $snapshot = is_array($redemption->frozen_policy_snapshot)
            ? $redemption->frozen_policy_snapshot
            : (is_array($redemption->policy_snapshot) ? $redemption->policy_snapshot : null);
        if ($snapshot === null) {
            throw new \DomainException('reward_safety_denied:safety_policy_provenance_missing');
        }
        $gate = $this->safety->check(
            $policy,
            $operation,
            (int) $redemption->user_id,
            null,
            $snapshot,
        );
        if (! $gate['ok']) {
            throw new \DomainException('reward_safety_denied:'.$gate['reason']);
        }
    }

    private function verifyChecksum(RewardPointRedemption $r, $allocations): void
    {
        $sequences = $allocations->pluck('sequence')->map(fn ($value) => (int) $value)->all();
        $grantIds = $allocations->pluck('reward_completed_order_grant_id')->map(fn ($value) => (int) $value)->all();
        if ($allocations->isEmpty()
            || (int) $allocations->sum('points_allocated') !== (int) $r->allocated_points
            || $sequences !== range(1, $allocations->count())
            || count(array_unique($grantIds)) !== count($grantIds)) {
            throw new \DomainException('allocation_aggregate_invalid');
        }
        $base = hash('sha256', json_encode(['order_id' => (int) $r->order_id, 'user_id' => (int) $r->user_id, 'policy_version_id' => (int) $r->policy_version_id, 'snapshot_id' => (int) $r->accepted_quote_snapshot_id, 'requested_points' => (int) $r->requested_points, 'allocated_points' => (int) $r->allocated_points, 'value_ore' => (int) $r->redemption_value_ore, 'rate' => (int) $r->points_per_nok_redemption], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $parts = $allocations->map(fn ($a) => [(int) $a->reward_completed_order_grant_id, (int) $a->points_allocated])->all();
        $expected = hash('sha256', json_encode(['redemption' => $base, 'allocations' => $parts], JSON_THROW_ON_ERROR));
        if (! is_string($r->allocation_checksum) || ! hash_equals($r->allocation_checksum, $expected)) {
            throw new \DomainException('allocation_checksum_invalid');
        }
    }

    private function existingReservationResult(RewardPointRedemption $redemption, int $requestedPoints): array
    {
        if ((int) $redemption->requested_points !== $requestedPoints) {
            return ['ok' => false, 'reason' => 'reservation_request_conflict', 'created' => false];
        }
        if ($redemption->status !== 'reserved') {
            return ['ok' => false, 'reason' => 'reservation_'.$redemption->status, 'redemption' => $redemption, 'created' => false];
        }

        return ['ok' => true, 'reason' => 'already_reserved', 'redemption' => $redemption, 'created' => false];
    }
}
