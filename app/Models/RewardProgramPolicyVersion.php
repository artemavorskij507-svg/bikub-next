<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RewardProgramPolicyVersion extends Model
{
    protected $fillable = ['version', 'rules', 'created_by', 'creation_reason'];
    protected $casts = ['rules' => 'array', 'effective_from' => 'datetime', 'submitted_at' => 'datetime', 'approved_at' => 'datetime', 'activated_at' => 'datetime', 'retired_at' => 'datetime'];
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by'); }
    public function activator(): BelongsTo { return $this->belongsTo(User::class, 'activated_by'); }
    public function auditState(): array { return $this->only(['id','version','state','rules','created_by','submitted_by','submitted_at','approved_by','approved_at','activated_by','activated_at','retired_by','retired_at','effective_from']); }
    protected static function booted(): void
    {
        static::updating(function (self $policy): void {
            if (in_array($policy->getOriginal('state'), ['approved', 'active', 'retired'], true)) {
                $allowed = match ($policy->getOriginal('state')) { 'approved' => ['state', 'activated_by', 'activated_at', 'activation_reason', 'effective_from', 'updated_at'], 'active' => ['state', 'retired_by', 'retired_at', 'retirement_reason', 'updated_at'], default => ['updated_at'] };
                if (array_diff(array_keys($policy->getDirty()), $allowed) !== []) throw new \LogicException('Reward policy versions are immutable.');
            }
        });
        static::deleting(fn () => throw new \LogicException('Reward policy versions are retained.'));
    }
}
