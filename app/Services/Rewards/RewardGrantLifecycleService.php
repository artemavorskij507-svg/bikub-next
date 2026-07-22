<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemptionAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class RewardGrantLifecycleService
{
    /** @return array{transitioned: bool, reason: string, grant: RewardCompletedOrderGrant} */
    public function mature(int $grantId): array
    {
        return DB::transaction(function () use ($grantId): array {
            $userId = (int) RewardCompletedOrderGrant::query()->whereKey($grantId)->valueOrFail('user_id');
            $balance = $this->lockedBalance($userId);
            $grant = RewardCompletedOrderGrant::query()->lockForUpdate()->findOrFail($grantId);
            if ($grant->state !== RewardCompletedOrderGrant::STATE_PENDING) {
                return $this->noop($grant, 'not_pending');
            }
            if ($grant->matures_at === null || $grant->matures_at->isFuture()) {
                return $this->noop($grant, 'not_due');
            }

            $points = (int) $grant->points_remaining;
            $settledDebt = min($points, (int) $balance->points_debt);
            $credited = $points - $settledDebt;
            $balance->points_debt -= $settledDebt;
            $balance->points_balance += $credited;
            $balance->points_lifetime_earned += $points;
            $balance->save();

            $ledger = RewardPointLedger::create([
                'user_id' => $grant->user_id,
                'entry_type' => 'earn',
                'points_delta' => $credited,
                'balance_after' => $balance->points_balance,
                'source_type' => 'completed_order_grant',
                'source_id' => $grant->id,
                'reason' => 'Completed-order grant matured',
                'idempotency_key' => $this->key($grant, 'mature'),
                'metadata' => ['grant_uuid' => $grant->uuid, 'order_id' => $grant->order_id],
            ]);
            $grant->state = RewardCompletedOrderGrant::STATE_AVAILABLE;
            $grant->available_at = now();
            $grant->maturity_ledger_id = $ledger->id;
            $grant->save();

            return ['transitioned' => true, 'reason' => 'matured', 'grant' => $grant];
        }, 3);
    }

    /** @return array{transitioned: bool, reason: string, grant: RewardCompletedOrderGrant} */
    public function expire(int $grantId): array
    {
        return DB::transaction(function () use ($grantId): array {
            $userId = (int) RewardCompletedOrderGrant::query()->whereKey($grantId)->valueOrFail('user_id');
            $balance = $this->lockedBalance($userId);
            $grant = RewardCompletedOrderGrant::query()->lockForUpdate()->findOrFail($grantId);
            if ($grant->state !== RewardCompletedOrderGrant::STATE_AVAILABLE) {
                return $this->noop($grant, 'not_available');
            }
            if ($grant->expires_at === null || $grant->expires_at->isFuture()) {
                return $this->noop($grant, 'not_due');
            }
            $points = (int) $grant->points_remaining;
            if ($points <= 0) {
                $hasActiveReservation = RewardPointRedemptionAllocation::query()
                    ->where('reward_completed_order_grant_id', $grant->id)
                    ->whereHas('redemption', fn ($query) => $query->where('status', 'reserved'))
                    ->exists();
                if ($hasActiveReservation) {
                    return $this->noop($grant, 'reservation_pending');
                }
                $grant->state = RewardCompletedOrderGrant::STATE_EXPIRED;
                $grant->expired_at ??= now();
                $grant->save();

                return ['transitioned' => true, 'reason' => 'expired', 'grant' => $grant];
            }

            if ((int) $balance->points_balance < $points) {
                throw new \DomainException('Grant lot remaining exceeds available loyalty balance.');
            }
            $balance->points_balance -= $points;
            $balance->points_expired += $points;
            $balance->save();

            $ledger = RewardPointLedger::create([
                'user_id' => $grant->user_id,
                'entry_type' => 'expire',
                'points_delta' => -$points,
                'balance_after' => $balance->points_balance,
                'source_type' => 'completed_order_grant',
                'source_id' => $grant->id,
                'reason' => 'Completed-order grant expired',
                'idempotency_key' => $this->key($grant, 'expire'),
                'metadata' => ['grant_uuid' => $grant->uuid, 'order_id' => $grant->order_id],
            ]);
            $grant->points_remaining = 0;
            $grant->points_expired += $points;
            $hasActiveReservation = RewardPointRedemptionAllocation::query()
                ->where('reward_completed_order_grant_id', $grant->id)
                ->whereHas('redemption', fn ($query) => $query->where('status', 'reserved'))
                ->exists();
            if (! $hasActiveReservation) {
                $grant->state = RewardCompletedOrderGrant::STATE_EXPIRED;
                $grant->expired_at = now();
            }
            $grant->terminal_ledger_id = $ledger->id;
            $grant->save();

            return ['transitioned' => true, 'reason' => 'expired', 'grant' => $grant];
        }, 3);
    }

    private function lockedBalance(int $userId): RewardLoyaltyBalance
    {
        RewardLoyaltyBalance::query()->insertOrIgnore([
            'uuid' => (string) Str::uuid(), 'user_id' => $userId,
            'points_balance' => 0, 'points_pending' => 0, 'points_lifetime_earned' => 0,
            'points_lifetime_spent' => 0, 'points_expired' => 0, 'status' => 'active',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return RewardLoyaltyBalance::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();
    }

    private function key(RewardCompletedOrderGrant $grant, string $transition): string
    {
        return 'completed-order-grant:'.$grant->id.':'.$transition;
    }

    private function noop(RewardCompletedOrderGrant $grant, string $reason): array
    {
        return ['transitioned' => false, 'reason' => $reason, 'grant' => $grant];
    }
}
