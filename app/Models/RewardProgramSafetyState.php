<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RewardProgramSafetyState extends Model
{
    protected $fillable = [
        'policy_version_id', 'contract_checksum', 'kill_switch_engaged',
        'generation', 'reason_code', 'changed_by', 'changed_at',
    ];

    protected $casts = [
        'kill_switch_engaged' => 'boolean',
        'generation' => 'integer',
        'changed_at' => 'datetime',
    ];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(RewardProgramPolicyVersion::class, 'policy_version_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
