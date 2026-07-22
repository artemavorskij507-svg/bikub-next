<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

final class RewardPointRedemptionAllocation extends Model
{
    protected $fillable = ['reward_point_redemption_id', 'reward_completed_order_grant_id', 'points_allocated', 'sequence', 'allocation_key'];

    protected $casts = ['points_allocated' => 'integer', 'sequence' => 'integer'];

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(RewardPointRedemption::class, 'reward_point_redemption_id');
    }

    public function grant(): BelongsTo
    {
        return $this->belongsTo(RewardCompletedOrderGrant::class, 'reward_completed_order_grant_id');
    }

    protected static function booted(): void
    {
        self::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
        self::updating(fn () => throw new \LogicException('Reward redemption allocations are immutable.'));
        self::deleting(fn () => throw new \LogicException('Reward redemption allocations are immutable.'));
    }
}
