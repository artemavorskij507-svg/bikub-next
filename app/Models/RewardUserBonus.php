<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R3B — A bonus assigned to a user (manual or via campaign).
 *
 * No-fake: a bonus is a loyalty benefit record, NOT money. It does not carry
 * monetary value. Points are only credited to the user's
 * loyalty balance by RewardLoyaltyService when the bonus is approved + applied.
 */
class RewardUserBonus extends Model
{
    use HasFactory;

    protected $table = 'reward_user_bonuses';

    protected $fillable = [
        'user_id',
        'reward_bonus_campaign_id',
        'status',
        'points_value',
        'reason',
        'approved_by',
        'applied_at',
        'expires_at',
        'revoked_at',
        'metadata',
    ];

    protected $casts = [
        'points_value' => 'integer',
        'applied_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(RewardBonusCampaign::class, 'reward_bonus_campaign_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    protected static function booted(): void
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) \Illuminate\Support\Str::uuid();
            }
        });
    }
}
