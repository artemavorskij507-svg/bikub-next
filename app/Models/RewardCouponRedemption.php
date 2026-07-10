<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * RewardCouponRedemption — immutable audit row for a coupon redemption
 * attempt (accepted or rejected). No payment, no payout, no money.
 */
class RewardCouponRedemption extends Model
{
    protected $fillable = [
        'coupon_id',
        'store_partner_id',
        'redeemed_by',
        'customer_user_id',
        'attribution_source',
        'status',
        'reason',
        'request_fingerprint',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(RewardCoupon::class, 'coupon_id');
    }

    public function storePartner(): BelongsTo
    {
        return $this->belongsTo(RewardStorePartner::class, 'store_partner_id');
    }

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    /**
     * Customer credited by the coupon reward trigger.
     * This is intentionally separate from redeemed_by (operator/actor).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }
}
