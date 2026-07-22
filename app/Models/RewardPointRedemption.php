<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RewardPointRedemption extends Model
{
    protected $fillable = ['user_id', 'order_id', 'quote_id', 'benefit_key', 'status', 'points_cost', 'eligible_subtotal_ore', 'benefit_ore', 'policy_snapshot', 'calculation_snapshot', 'quote_basis_hash', 'transition_reason', 'reservation_key', 'spend_key', 'reversal_key', 'spend_ledger_id', 'reversal_ledger_id', 'reserved_at', 'applied_at', 'spent_at', 'released_at', 'reversed_at', 'policy_version_id', 'accepted_quote_snapshot_id', 'requested_points', 'allocated_points', 'redemption_value_ore', 'points_per_nok_redemption', 'allocation_checksum', 'frozen_policy_snapshot'];

    protected function casts(): array
    {
        return ['points_cost' => 'integer', 'eligible_subtotal_ore' => 'integer', 'benefit_ore' => 'integer', 'policy_snapshot' => 'array', 'calculation_snapshot' => 'array', 'quote_basis_hash' => 'string', 'transition_reason' => 'string', 'reserved_at' => 'datetime', 'applied_at' => 'datetime', 'spent_at' => 'datetime', 'released_at' => 'datetime', 'reversed_at' => 'datetime', 'requested_points' => 'integer', 'allocated_points' => 'integer', 'redemption_value_ore' => 'integer', 'points_per_nok_redemption' => 'integer', 'frozen_policy_snapshot' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(RewardPointRedemptionAllocation::class);
    }

    public function policyVersion(): BelongsTo
    {
        return $this->belongsTo(RewardProgramPolicyVersion::class, 'policy_version_id');
    }

    public function acceptedQuoteSnapshot(): BelongsTo
    {
        return $this->belongsTo(OrderPriceQuoteAllocationSnapshot::class, 'accepted_quote_snapshot_id');
    }

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->uuid ??= (string) Str::uuid());
        static::updating(function (self $m): void {
            $immutable = ['uuid', 'user_id', 'order_id', 'quote_id', 'benefit_key', 'points_cost', 'eligible_subtotal_ore', 'benefit_ore', 'policy_snapshot', 'reservation_key', 'policy_version_id', 'accepted_quote_snapshot_id', 'requested_points', 'allocated_points', 'redemption_value_ore', 'points_per_nok_redemption', 'allocation_checksum', 'frozen_policy_snapshot', 'created_at'];
            if ($m->isDirty($immutable)) {
                throw new \LogicException('Reward point redemption origin is immutable.');
            }
        });
    }
}
