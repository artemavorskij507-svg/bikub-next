<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardReferral extends Model
{
    protected $fillable = [
        'referrer_user_id',
        'referred_user_id',
        'referral_code_id',
        'status',
        'qualifying_order_id',
        'qualified_at',
        'rejected_reason',
        'fraud_flags',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'qualified_at' => 'datetime',
            'fraud_flags' => 'array',
            'metadata' => 'array',
            'status' => 'string',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function code(): BelongsTo
    {
        return $this->belongsTo(RewardReferralCode::class, 'referral_code_id');
    }

    public function qualifyingOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'qualifying_order_id');
    }
}
