<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class RewardPilotParticipant extends Model
{
    protected $fillable = ['policy_version_id','user_id','state','approved_by','approved_at','revoked_by','revoked_at'];
    protected $casts = ['approved_at' => 'datetime', 'revoked_at' => 'datetime'];
}
