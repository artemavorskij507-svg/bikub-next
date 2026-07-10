<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RewardPointRedemption extends Model
{
    protected $fillable = ['user_id','order_id','quote_id','benefit_key','status','points_cost','eligible_subtotal_ore','benefit_ore','policy_snapshot','calculation_snapshot','quote_basis_hash','transition_reason','reservation_key','spend_key','reversal_key','spend_ledger_id','reversal_ledger_id','reserved_at','applied_at','spent_at','released_at','reversed_at'];

    protected function casts(): array
    {
        return ['points_cost'=>'integer','eligible_subtotal_ore'=>'integer','benefit_ore'=>'integer','policy_snapshot'=>'array','calculation_snapshot'=>'array','quote_basis_hash'=>'string','transition_reason'=>'string','reserved_at'=>'datetime','applied_at'=>'datetime','spent_at'=>'datetime','released_at'=>'datetime','reversed_at'=>'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }
}
