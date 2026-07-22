<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R3B — Per-user loyalty POINTS balance.
 *
 * No-fake: this is a pilot loyalty points balance, NOT a wallet, NOT a
 * monetary balance. Every column is an
 * unsigned point counter. The public surface is /account/rewards/loyalty —
 * never /wallet (worker earnings module).
 *
 * The balance is ONLY mutated through RewardLoyaltyService, which writes an
 * immutable ledger row for every change.
 */
class RewardLoyaltyBalance extends Model
{
    use HasFactory;

    protected $table = 'reward_loyalty_balances';

    protected $fillable = [
        'user_id',
        'points_balance',
        'points_pending',
        'points_lifetime_earned',
        'points_lifetime_spent',
        'points_expired',
        'points_debt',
        'status',
        'disclaimer_accepted_at',
        'metadata',
    ];

    protected $casts = [
        'points_balance' => 'integer',
        'points_pending' => 'integer',
        'points_lifetime_earned' => 'integer',
        'points_lifetime_spent' => 'integer',
        'points_expired' => 'integer',
        'points_debt' => 'integer',
        'disclaimer_accepted_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(RewardPointLedger::class, 'user_id', 'user_id');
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
