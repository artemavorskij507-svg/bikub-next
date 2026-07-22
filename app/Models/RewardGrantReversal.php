<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RewardGrantReversal extends Model
{
    public $timestamps=false;
    protected $fillable=['reward_completed_order_grant_id','user_id','basis_type','basis_id','idempotency_key','scope','points_reversed','debt_created','policy_snapshot','basis_snapshot'];
    protected $casts=['points_reversed'=>'integer','debt_created'=>'integer','policy_snapshot'=>'array','basis_snapshot'=>'array','created_at'=>'datetime'];

    public function grant(): BelongsTo
    {
        return $this->belongsTo(RewardCompletedOrderGrant::class, 'reward_completed_order_grant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Reward grant reversals are append-only.'));
        static::deleting(fn () => throw new \LogicException('Reward grant reversals are append-only.'));
    }
}
