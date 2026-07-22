<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class RewardProgramMonthlyBudget extends Model
{
    protected $fillable = ['policy_version_id','period_start','budget_limit_ore','liability_ore_used','points_issued','grants_issued'];
    protected $casts = ['period_start' => 'date', 'budget_limit_ore' => 'integer', 'liability_ore_used' => 'integer', 'points_issued' => 'integer', 'grants_issued' => 'integer'];
}
