<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class RewardUserMonthlyEarningCounter extends Model
{
    protected $fillable = ['policy_version_id','user_id','period_start','points_limit','points_issued','liability_ore_used','grants_issued'];
    protected $casts = ['period_start' => 'date', 'points_limit' => 'integer', 'points_issued' => 'integer', 'liability_ore_used' => 'integer', 'grants_issued' => 'integer'];
}
