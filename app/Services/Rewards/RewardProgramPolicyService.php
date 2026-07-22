<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class RewardProgramPolicyService
{
    public function __construct(
        private RewardAdminAuditService $audit,
        private RewardProgramPolicyRulesValidator $rules,
        private RewardSafetyStateService $safetyStates,
    ) {}

    public function createDraft(User $actor, array $rules, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.manage');
        return DB::transaction(function () use ($actor, $rules, $reason, $correlationId, $idempotencyKey) {
            if (DB::getDriverName() === 'pgsql') DB::select('SELECT pg_advisory_xact_lock(?)', [719150001]);
            $policy = new RewardProgramPolicyVersion(['version' => ((int) RewardProgramPolicyVersion::max('version')) + 1, 'rules' => $rules, 'created_by' => $actor->id, 'creation_reason' => $this->reason($reason)]); $policy->forceFill(['state' => 'draft'])->save();
            $this->audit->record($actor, 'reward_policy.created', $policy::class, $policy->id, [], $policy->auditState(), 'policy_create', $reason, $correlationId, $idempotencyKey);
            return $policy;
        }, 3);
    }

    public function updateDraft(RewardProgramPolicyVersion $policy, User $actor, array $rules, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.manage');
        $reason = $this->reason($reason);

        return DB::transaction(function () use ($policy, $actor, $rules, $reason, $correlationId, $idempotencyKey) {
            $policy = RewardProgramPolicyVersion::query()->lockForUpdate()->findOrFail($policy->id);
            if ($policy->state !== 'draft' || $policy->created_by !== $actor->id || $policy->submitted_at) {
                throw new RewardPolicyLifecycleException('POLICY_DRAFT_EDIT_NOT_ALLOWED');
            }

            $before = $policy->auditState();
            $policy->forceFill(['rules' => $rules])->save();
            $this->audit->record($actor, 'reward_policy.draft_updated', $policy::class, $policy->id, $before, $policy->auditState(), 'policy_draft_update', $reason, $correlationId, $idempotencyKey);

            return $policy;
        });
    }

    public function submit(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.manage');
        if ($policy->state !== 'draft' || $policy->created_by !== $actor->id || $policy->submitted_at) throw new RewardPolicyLifecycleException('POLICY_SUBMIT_NOT_ALLOWED');
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            $before = $policy->auditState(); $policy->forceFill(['submitted_by' => $actor->id, 'submitted_at' => now(), 'submission_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.submitted', $policy::class, $policy->id, $before, $policy->auditState(), 'policy_submit', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    public function approve(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorize($actor, 'rewards.approve');
        if ($policy->state !== 'draft' || ! $policy->submitted_at || ! $policy->submitted_by || blank($policy->submission_reason)) throw new RewardPolicyLifecycleException('POLICY_APPROVAL_REQUIRES_SUBMISSION');
        if ($policy->created_by === $actor->id || $policy->submitted_by === $actor->id) throw new RewardPolicyLifecycleException('POLICY_SELF_APPROVAL_DENIED');
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            $before = $policy->auditState(); $policy->forceFill(['state' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'approval_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.approved', $policy::class, $policy->id, $before, $policy->auditState(), 'policy_approve', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    public function activate(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorizeOwner($actor); if ($policy->state !== 'approved') throw new RewardPolicyLifecycleException('POLICY_ACTIVATION_REQUIRES_APPROVAL'); $this->rules->validateForActivation($policy->rules ?? []);
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            if (RewardProgramPolicyVersion::where('state', 'active')->lockForUpdate()->exists()) throw new RewardPolicyLifecycleException('POLICY_ACTIVE_ALREADY_EXISTS');
            $before = $policy->auditState();
            $this->safetyStates->initialize($policy, $actor, 'policy_activation_default_engaged', $correlationId);
            $policy->forceFill(['state' => 'active', 'activated_by' => $actor->id, 'activated_at' => now(), 'effective_from' => $policy->effective_from ?? now(), 'activation_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.activated', $policy::class, $policy->id, $before, $policy->auditState(), 'policy_activate', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    public function retire(RewardProgramPolicyVersion $policy, User $actor, string $reason, string $correlationId, ?string $idempotencyKey): RewardProgramPolicyVersion
    {
        $this->authorizeOwner($actor); if ($policy->state !== 'active') throw new RewardPolicyLifecycleException('POLICY_RETIRE_REQUIRES_ACTIVE');
        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $idempotencyKey) {
            $before = $policy->auditState(); $policy->forceFill(['state' => 'retired', 'retired_by' => $actor->id, 'retired_at' => now(), 'retirement_reason' => $this->reason($reason)])->save();
            $this->audit->record($actor, 'reward_policy.retired', $policy::class, $policy->id, $before, $policy->auditState(), 'policy_retire', $reason, $correlationId, $idempotencyKey); return $policy;
        });
    }

    private function authorize(User $actor, string $permission): void { if (! $actor->can($permission)) throw new AuthorizationException('REWARDS_PERMISSION_DENIED'); }
    private function authorizeOwner(User $actor): void { $this->authorize($actor, 'rewards.approve'); if (! $actor->hasRole('owner')) throw new AuthorizationException('REWARDS_OWNER_PERMISSION_DENIED'); }
    private function reason(string $reason): string { if (blank($reason)) throw new RewardPolicyLifecycleException('POLICY_REASON_REQUIRED'); return $reason; }
}
