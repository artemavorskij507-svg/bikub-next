<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RewardSafetyEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'policy_version_id', 'user_id', 'order_id', 'grant_id', 'actor_id',
        'event_type', 'operation', 'reason_code', 'idempotency_key', 'points', 'liability_ore',
        'context', 'created_at',
    ];

    protected $casts = [
        'points' => 'integer',
        'liability_ore' => 'integer',
        'context' => 'array',
        'created_at' => 'datetime',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(RewardProgramPolicyVersion::class, 'policy_version_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Reward safety events are append-only.'));
        static::deleting(fn () => throw new \LogicException('Reward safety events are append-only.'));
    }
}
