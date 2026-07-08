<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * R3B — Loyalty points core service.
 *
 * No-fake rules enforced here:
 *  - Points are pilot loyalty BENEFITS, not money. No monetary value.
 *  - Every balance mutation writes ONE immutable ledger row.
 *  - Balance is locked (lockForUpdate) before mutation; never goes negative.
 *  - Idempotency key prevents duplicate credits (double POST / replay).
 *  - No payment mutations anywhere in this service.
 *
 * This service is the ONLY place that mutates RewardLoyaltyBalance.
 * RewardBonusService credits points exclusively through here.
 */
class RewardLoyaltyService
{
    /**
     * Get the balance row, creating it if missing. Creation happens inside a
     * transaction with a locked user row to avoid duplicates.
     */
    public function getOrCreateBalance(User $user): RewardLoyaltyBalance
    {
        return DB::transaction(function () use ($user) {
            $existing = RewardLoyaltyBalance::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            return RewardLoyaltyBalance::create([
                'user_id' => $user->id,
                'points_balance' => 0,
                'points_pending' => 0,
                'points_lifetime_earned' => 0,
                'points_lifetime_spent' => 0,
                'points_expired' => 0,
                'status' => 'active',
            ]);
        });
    }

    /**
     * Credit points to a user. Writes an immutable 'earn' ledger row.
     * Idempotent: same idempotency_key is never applied twice.
     */
    public function creditPoints(User $user, int $points, array $context = []): RewardPointLedger
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Credit amount must be positive.');
        }

        $idempotencyKey = $context['idempotency_key'] ?? null;
        if ($idempotencyKey && $this->enforceIdempotency($idempotencyKey)) {
            // Already applied — return the existing ledger row instead of double-crediting.
            /** @var RewardPointLedger|null $existing */
            $existing = RewardPointLedger::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($user, $points, $context, $idempotencyKey) {
            $balance = $this->getOrCreateBalance($user);
            $balance->refresh();
            $balance->lockForUpdate();

            $balance->points_balance += $points;
            $balance->points_lifetime_earned += $points;
            $balance->saveQuietly();

            return $this->writeLedgerEntry($balance, 'earn', $points, $context, $idempotencyKey);
        });
    }

    /**
     * Debit points from a user. Writes a 'spend' ledger row.
     * Refuses to go negative.
     */
    public function debitPoints(User $user, int $points, array $context = []): RewardPointLedger
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Debit amount must be positive.');
        }

        return DB::transaction(function () use ($user, $points, $context) {
            $balance = $this->getOrCreateBalance($user);
            $balance->refresh();
            $balance->lockForUpdate();

            if ($balance->points_balance < $points) {
                throw new \DomainException('Insufficient loyalty points.');
            }

            $balance->points_balance -= $points;
            $balance->points_lifetime_spent += $points;
            $balance->saveQuietly();

            return $this->writeLedgerEntry($balance, 'spend', -$points, $context, $context['idempotency_key'] ?? null);
        });
    }

    /**
     * Mark points as expired. Writes an 'expire' ledger row (negative delta).
     */
    public function expirePoints(User $user, int $points, array $context = []): RewardPointLedger
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Expire amount must be positive.');
        }

        return DB::transaction(function () use ($user, $points, $context) {
            $balance = $this->getOrCreateBalance($user);
            $balance->refresh();
            $balance->lockForUpdate();

            $expired = min($points, $balance->points_balance);
            $balance->points_balance -= $expired;
            $balance->points_expired += $expired;
            $balance->saveQuietly();

            return $this->writeLedgerEntry($balance, 'expire', -$expired, $context, $context['idempotency_key'] ?? null);
        });
    }

    /**
     * Admin adjustment (positive or negative). Writes an 'adjust' ledger row.
     * Never pushes balance negative.
     */
    public function adjustPoints(User $user, int $points, array $context = []): RewardPointLedger
    {
        if ($points === 0) {
            throw new \InvalidArgumentException('Adjust amount must be non-zero.');
        }

        return DB::transaction(function () use ($user, $points, $context) {
            $balance = $this->getOrCreateBalance($user);
            $balance->refresh();
            $balance->lockForUpdate();

            if ($points < 0 && $balance->points_balance < abs($points)) {
                throw new \DomainException('Adjustment would make loyalty points negative.');
            }

            $balance->points_balance += $points;
            if ($points > 0) {
                $balance->points_lifetime_earned += $points;
            } else {
                $balance->points_lifetime_spent += abs($points);
            }
            $balance->saveQuietly();

            return $this->writeLedgerEntry($balance, 'adjust', $points, $context, $context['idempotency_key'] ?? null);
        });
    }

    /**
     * Writes one immutable ledger row. This is the ONLY method that inserts
     * into reward_point_ledger.
     */
    protected function writeLedgerEntry(
        RewardLoyaltyBalance $balance,
        string $entryType,
        int $pointsDelta,
        array $context,
        ?string $idempotencyKey
    ): RewardPointLedger {
        return RewardPointLedger::create([
            'user_id' => $balance->user_id,
            'entry_type' => $entryType,
            'points_delta' => $pointsDelta,
            'balance_after' => $balance->points_balance,
            'source_type' => $context['source_type'] ?? null,
            'source_id' => $context['source_id'] ?? null,
            'created_by' => $context['created_by'] ?? null,
            'reason' => $context['reason'] ?? null,
            'idempotency_key' => $idempotencyKey,
            'metadata' => $context['metadata'] ?? null,
        ]);
    }

    /**
     * Returns true if an idempotency key was already consumed.
     */
    public function enforceIdempotency(string $key): bool
    {
        return RewardPointLedger::where('idempotency_key', $key)->exists();
    }
}
