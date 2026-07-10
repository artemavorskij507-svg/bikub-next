<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RewardBenefitEntitlement extends Model
{
    protected $fillable = ['user_id','referral_id','order_id','quote_id','benefit_key','status','percentage_bps','cap_ore','eligible_subtotal_ore','discount_ore','policy_snapshot','calculation_snapshot','quote_basis_hash','transition_reason','issuance_key','expires_at','reserved_at','applied_at','released_at','consumed_at'];

    protected function casts(): array
    {
        return ['percentage_bps'=>'integer','cap_ore'=>'integer','eligible_subtotal_ore'=>'integer','discount_ore'=>'integer','policy_snapshot'=>'array','calculation_snapshot'=>'array','quote_basis_hash'=>'string','transition_reason'=>'string','expires_at'=>'datetime','reserved_at'=>'datetime','applied_at'=>'datetime','released_at'=>'datetime','consumed_at'=>'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $model) => $model->uuid ??= (string) Str::uuid());
    }
}
