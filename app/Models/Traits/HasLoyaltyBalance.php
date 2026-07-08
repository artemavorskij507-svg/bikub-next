<?php

declare(strict_types=1);

namespace App\Models\Traits;

use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardUserBonus;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Safe relation bridge for User -> loyalty points (R3B).
 *
 * No-fake: this is pilot loyalty POINTS only. It does NOT touch the worker
 * earnings module (/wallet, worker earnings profile, settlement tables). The balance
 * is mutated solely through RewardLoyaltyService.
 */
trait HasLoyaltyBalance
{
    public function loyaltyBalance(): HasOne
    {
        return $this->hasOne(RewardLoyaltyBalance::class, 'user_id');
    }

    public function loyaltyLedgerEntries(): HasMany
    {
        return $this->hasMany(RewardPointLedger::class, 'user_id');
    }

    public function userBonuses(): HasMany
    {
        return $this->hasMany(RewardUserBonus::class, 'user_id');
    }

    /**
     * Returns the balance row or null. Does NOT create rows (creation is the
     * service's job, inside a transaction with a locked row).
     */
    public function getLoyaltyBalance(): ?RewardLoyaltyBalance
    {
        return $this->loyaltyBalance;
    }
}
