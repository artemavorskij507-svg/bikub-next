<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Models\RewardStorePartnerUser;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RewardStorePartner — a local business that can redeem BiKuBe coupons.
 *
 * No-fake: a partner is ONLY a redemption location. It holds no money,
 * no payout liability, and no wallet balance.
 */
class RewardStorePartner extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'status',
        'contact_email',
        'contact_phone',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function coupons(): HasMany
    {
        return $this->hasMany(RewardCoupon::class, 'store_partner_id');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RewardCouponRedemption::class, 'store_partner_id');
    }

    public function partnerUsers(): HasMany
    {
        return $this->hasMany(RewardStorePartnerUser::class, 'reward_store_partner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'reward_store_partner_user')
            ->withPivot(['role', 'status', 'metadata'])
            ->withTimestamps();
    }

    public function activeUsers(): BelongsToMany
    {
        return $this->users()->wherePivot('status', 'active');
    }

    public function operators(): BelongsToMany
    {
        return $this->activeUsers()->wherePivotIn('role', ['owner', 'operator']);
    }
}
