<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RewardProgramPolicyService
{
    public function __construct(private RewardAdminAuditService $audit) {}

    public function createDraft(User $actor, array $rules, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.manage');
        return DB::transaction(function () use ($actor, $rules, $reason, $correlationId, $idempotencyKey) {
            $policy = RewardProgramPolicyVersion::create(['version' => ((int) RewardProgramPolicyVersion::max('version')) + 1, 'state' => 'draft', 'rules' => $rules, 'created_by' => $actor->id, 'creation_reason' => $this->reason($reason)]);
            $this->audit->record($actor, 'reward_policy.created', $policy::class, $policy->id, [], $policy->toArray(), 'policy_create', $reason, $correlationId, $idempotencyKey);
            return $policy;
        });
    }

    public function submit(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.manage');
        if ($policy->state !== 'draft' || $policy->created_by !== $actor->id) throw ValidationException::withMessages(['state' => 'Only the requester may submit their draft.']);
        if ($policy->submitted_at) throw ValidationException::withMessages(['state' => 'Draft is already submitted.']);
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            $before = $policy->toArray(); $policy->forceFill(['submitted_by' => $actor->id, 'submitted_at' => now(), 'submission_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.submitted', $policy::class, $policy->id, $before, $policy->toArray(), 'policy_submit', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    public function approve(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.approve');
        if ($policy->state !== 'draft') throw ValidationException::withMessages(['state' => 'Only draft policies can be approved.']);
        if ($policy->created_by === $actor->id) throw ValidationException::withMessages(['approval' => 'Requester may not approve their own policy.']);
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            $before = $policy->toArray(); $policy->forceFill(['state' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'approval_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.approved', $policy::class, $policy->id, $before, $policy->toArray(), 'policy_approve', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    public function activate(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        if (! $actor->hasRole('owner')) throw new AuthorizationException('Only owner may activate reward policy.');
        if ($policy->state !== 'approved') throw ValidationException::withMessages(['state' => 'Only approved policies can be activated.']);
        $this->assertComplete($policy->rules ?? []);
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            if (RewardProgramPolicyVersion::where('state', 'active')->lockForUpdate()->exists()) throw ValidationException::withMessages(['state' => 'A policy is already active. Retire it before activation.']);
            $before = $policy->toArray(); $policy->forceFill(['state' => 'active', 'activated_by' => $actor->id, 'activated_at' => now(), 'effective_from' => $policy->effective_from ?? now(), 'activation_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.activated', $policy::class, $policy->id, $before, $policy->toArray(), 'policy_activate', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    public function retire(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        if (! $actor->hasRole('owner')) throw new AuthorizationException('Only owner may retire reward policy.');
        if ($policy->state !== 'active') throw ValidationException::withMessages(['state' => 'Only active policies can be retired.']);
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            $before = $policy->toArray(); $policy->forceFill(['state' => 'retired', 'retired_by' => $actor->id, 'retired_at' => now(), 'retirement_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.retired', $policy::class, $policy->id, $before, $policy->toArray(), 'policy_retire', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    private function authorize(User $actor, string $permission): void { if (! $actor->can($permission)) throw new AuthorizationException('Unauthorized rewards operation.'); }
    private function reason(string $reason): string { if (blank($reason)) throw ValidationException::withMessages(['reason' => 'Reason is required.']); return $reason; }
    private function assertComplete(array $rules): void { foreach (['program_enabled','points_per_nok','points_per_order','minimum_order_ore','pending_days','expiry_days','points_per_nok_redemption','maximum_redemption_ore','referral'] as $key) if (! array_key_exists($key, $rules) || $rules[$key] === null) throw ValidationException::withMessages(['rules' => "Activation requires {$key}."]); }
}
