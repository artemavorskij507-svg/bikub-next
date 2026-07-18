<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RewardAdminAudit extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['before_state' => 'array', 'after_state' => 'array', 'request_context' => 'array'];
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
    protected static function booted(): void { static::updating(fn () => throw new \LogicException('Reward admin audits are append-only.')); static::deleting(fn () => throw new \LogicException('Reward admin audits are append-only.')); }
}
