<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class RewardSafetyStateService
{
    public function __construct(
        private readonly RewardSafetyContract $contracts,
        private readonly RewardAdminAuditService $audits,
    ) {
    }

    public function initialize(
        RewardProgramPolicyVersion $policy,
        User $actor,
        string $reason,
        string $correlationId,
    ): RewardProgramSafetyState {
        $this->authorizeOwner($actor);
        $reason = $this->reason($reason);
        $safety = $this->contracts->safety($policy->rules ?? []);
        $checksum = $this->contracts->checksum($policy->rules ?? []);

        return DB::transaction(function () use ($policy, $actor, $reason, $correlationId, $safety, $checksum): RewardProgramSafetyState {
            $existing = RewardProgramSafetyState::query()
                ->where('policy_version_id', $policy->id)
                ->lockForUpdate()
                ->first();
            if ($existing) {
                if (! hash_equals((string) $existing->contract_checksum, $checksum)) {
                    throw new RewardPolicyLifecycleException('SAFETY_CONTRACT_CHECKSUM_CONFLICT');
                }

                return $existing;
            }

            $state = RewardProgramSafetyState::create([
                'policy_version_id' => $policy->id,
                'contract_checksum' => $checksum,
                'kill_switch_engaged' => $safety['initial_kill_switch_engaged'],
                'generation' => 1,
                'reason_code' => $reason,
                'changed_by' => $actor->id,
                'changed_at' => now(),
            ]);
            $this->event($state, $actor, 'kill_switch_initialized', 'initialize', $reason);
            $this->audits->record(
                $actor,
                'reward_safety.kill_switch_initialized',
                $state::class,
                $state->id,
                [],
                $state->toArray(),
                $reason,
                $reason,
                $correlationId,
                'reward-safety-state:'.$state->id.':1',
            );

            return $state;
        }, 3);
    }

    public function setKillSwitch(
        RewardProgramPolicyVersion $policy,
        User $actor,
        bool $engaged,
        string $reason,
        string $correlationId,
    ): RewardProgramSafetyState {
        $this->authorizeOwner($actor);
        $reason = $this->reason($reason);
        $checksum = $this->contracts->checksum($policy->rules ?? []);

        return DB::transaction(function () use ($policy, $actor, $engaged, $reason, $correlationId, $checksum): RewardProgramSafetyState {
            $state = RewardProgramSafetyState::query()
                ->where('policy_version_id', $policy->id)
                ->lockForUpdate()
                ->first();
            if (! $state) {
                throw new RewardPolicyLifecycleException('SAFETY_STATE_MISSING');
            }
            if (! is_string($state->contract_checksum) || ! hash_equals($state->contract_checksum, $checksum)) {
                throw new RewardPolicyLifecycleException('SAFETY_CONTRACT_CHECKSUM_CONFLICT');
            }
            if ($state->kill_switch_engaged === $engaged) {
                return $state;
            }

            $before = $state->toArray();
            $state->forceFill([
                'kill_switch_engaged' => $engaged,
                'generation' => (int) $state->generation + 1,
                'reason_code' => $reason,
                'changed_by' => $actor->id,
                'changed_at' => now(),
            ])->save();
            $event = $engaged ? 'kill_switch_engaged' : 'kill_switch_disengaged';
            $this->event($state, $actor, $event, 'kill_switch', $reason);
            $this->audits->record(
                $actor,
                'reward_safety.'.$event,
                $state::class,
                $state->id,
                $before,
                $state->toArray(),
                $reason,
                $reason,
                $correlationId,
                'reward-safety-state:'.$state->id.':'.$state->generation,
            );

            return $state->refresh();
        }, 3);
    }

    private function event(RewardProgramSafetyState $state, User $actor, string $type, string $operation, string $reason): void
    {
        RewardSafetyEvent::create([
            'policy_version_id' => $state->policy_version_id,
            'actor_id' => $actor->id,
            'event_type' => $type,
            'operation' => $operation,
            'reason_code' => $reason,
            'points' => 0,
            'liability_ore' => 0,
            'context' => ['generation' => $state->generation, 'contract_checksum' => $state->contract_checksum],
            'created_at' => now(),
        ]);
    }

    private function authorizeOwner(User $actor): void
    {
        if (! $actor->can('rewards.approve') || ! $actor->hasRole('owner')) {
            throw new AuthorizationException('REWARDS_OWNER_PERMISSION_DENIED');
        }
    }

    private function reason(string $reason): string
    {
        if (blank($reason)) {
            throw new RewardPolicyLifecycleException('SAFETY_REASON_REQUIRED');
        }

        return $reason;
    }
}
