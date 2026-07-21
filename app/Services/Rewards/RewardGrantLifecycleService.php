<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use Illuminate\Support\Facades\DB;

final class RewardGrantLifecycleService
{
    /** @return array{transitioned: bool, reason: string, grant: RewardCompletedOrderGrant} */
    public function mature(int $grantId): array
    {
        return DB::transaction(function () use ($grantId): array {
            $grant = RewardCompletedOrderGrant::query()->lockForUpdate()->findOrFail($grantId);
            if ($grant->state !== RewardCompletedOrderGrant::STATE_PENDING) {
                return $this->noop($grant, 'not_pending');
            }
            if ($grant->matures_at === null || $grant->matures_at->isFuture()) {
                return $this->noop($grant, 'not_due');
            }

            $balance = $this->lockedBalance((int) $grant->user_id);
            $points = (int) $grant->points_remaining;
            $balance->points_balance += $points;
            $balance->points_lifetime_earned += $points;
            $balance->save();

            $ledger = RewardPointLedger::create([
                'user_id' => $grant->user_id,
                'entry_type' => 'earn',
                'points_delta' => $points,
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
            $grant = RewardCompletedOrderGrant::query()->lockForUpdate()->findOrFail($grantId);
            if ($grant->state !== RewardCompletedOrderGrant::STATE_AVAILABLE) {
                return $this->noop($grant, 'not_available');
            }
            if ($grant->expires_at === null || $grant->expires_at->isFuture()) {
                return $this->noop($grant, 'not_due');
            }
            $points = (int) $grant->points_remaining;
            if ($points <= 0) {
                return $this->noop($grant, 'nothing_remaining');
            }

            $balance = $this->lockedBalance((int) $grant->user_id);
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
            $grant->state = RewardCompletedOrderGrant::STATE_EXPIRED;
            $grant->expired_at = now();
            $grant->terminal_ledger_id = $ledger->id;
            $grant->save();

            return ['transitioned' => true, 'reason' => 'expired', 'grant' => $grant];
        }, 3);
    }

    private function lockedBalance(int $userId): RewardLoyaltyBalance
    {
        RewardLoyaltyBalance::query()->insertOrIgnore([
            'uuid' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $userId,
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
