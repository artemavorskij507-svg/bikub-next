<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RewardCoupon — a pilot benefit coupon (NOT cash, NOT a NOK balance,
 * NOT withdrawable, NOT a payout).
 *
 * `value` is a benefit amount in an abstract BiKuBe benefit unit
 * (currency = null). It is never a payment, never wallet money.
 */
class RewardCoupon extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;
    protected $primaryKey = 'uuid';

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $fillable = [
        'uuid',
        'code',
        'title',
        'description',
        'type',
        'value',
        'currency',
        'status',
        'user_id',
        'store_partner_id',
        'issued_by',
        'redeemed_by',
        'redeemed_at',
        'expires_at',
        'max_uses',
        'uses_count',
        'qr_payload',
        'terms',
        'fraud_flags',
        'metadata',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'qr_payload' => 'array',
        'terms' => 'array',
        'fraud_flags' => 'array',
        'metadata' => 'array',
        'redeemed_at' => 'datetime',
        'expires_at' => 'datetime',
        'max_uses' => 'integer',
        'uses_count' => 'integer',
    ];

    /**
     * Assigned customer who owns this coupon for reward attribution.
     *
     * R3F-Ed formalizes reward_coupons.user_id as the assigned customer.
     * Do not use redeemed_by for customer attribution.
     */
    public function assignedCustomer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->assignedCustomer();
    }

    public function storePartner(): BelongsTo
    {
        return $this->belongsTo(RewardStorePartner::class, 'store_partner_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(RewardCouponRedemption::class, 'coupon_id');
    }

    public function isRedeemable(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        if ($this->uses_count >= $this->max_uses) {
            return false;
        }

        return true;
    }
}
