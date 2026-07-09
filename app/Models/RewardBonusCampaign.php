<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R3B — Bonus campaign definition.
 *
 * No-fake: a campaign grants loyalty POINTS (benefit units), never money.
 * No monetary value, no monetary fields exist on this model.
 */
class RewardBonusCampaign extends Model
{
    use HasFactory;

    protected $table = 'reward_bonus_campaigns';

    protected $fillable = [
        'name',
        'slug',
        'type',
        'target',
        'reward_type',
        'points_value',
        'status',
        'starts_at',
        'ends_at',
        'max_uses',
        'uses_count',
        'terms',
        'metadata',
        'created_by',
    ];

    protected $casts = [
        'points_value' => 'integer',
        'max_uses' => 'integer',
        'uses_count' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'terms' => 'array',
        'metadata' => 'array',
    ];

    public function userBonuses(): HasMany
    {
        return $this->hasMany(RewardUserBonus::class, 'reward_bonus_campaign_id');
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
