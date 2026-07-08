<?php

declare(strict_types=1);

namespace App\Models\Traits;

use App\Models\RewardStorePartner;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Minimal, safe relation bridge for User -> RewardStorePartner.
 * Kept in a trait so User model body is not heavily edited.
 */
trait HasRewardStorePartners
{
    public function rewardStorePartners(): BelongsToMany
    {
        return $this->belongsToMany(RewardStorePartner::class, 'reward_store_partner_user')
            ->withPivot(['role', 'status', 'metadata'])
            ->withTimestamps();
    }

    public function activeRewardStorePartners(): BelongsToMany
    {
        return $this->rewardStorePartners()->wherePivot('status', 'active');
    }

    public function canRedeemForPartner(int|string $partnerId): bool
    {
        return $this->activeRewardStorePartners()
            ->wherePivot('reward_store_partner_id', $partnerId)
            ->wherePivotIn('role', ['owner', 'operator'])
            ->exists();
    }
}
