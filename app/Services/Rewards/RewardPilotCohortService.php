<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardPilotParticipant;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class RewardPilotCohortService
{
    public function __construct(
        private readonly RewardSafetyContract $contracts,
        private readonly RewardAdminAuditService $audits,
    ) {
    }

    /** @return array{ok:bool,reason:string,participant?:RewardPilotParticipant} */
    public function approve(RewardProgramPolicyVersion $policy, User $participant, User $actor, string $reason, string $correlationId): array
    {
        $this->authorizeOwner($actor);
        if (blank($reason)) {
            throw new RewardPolicyLifecycleException('SAFETY_REASON_REQUIRED');
        }
        $safety = $this->contracts->safety($policy->rules ?? []);
        $checksum = $this->contracts->checksum($policy->rules ?? []);

        return DB::transaction(function () use ($policy, $participant, $actor, $reason, $correlationId, $safety, $checksum): array {
            $state = RewardProgramSafetyState::where('policy_version_id', $policy->id)->lockForUpdate()->first();
            if (! $state) {
                return ['ok' => false, 'reason' => 'safety_state_missing'];
            }
            if (! is_string($state->contract_checksum) || ! hash_equals($state->contract_checksum, $checksum)) {
                return ['ok' => false, 'reason' => 'safety_contract_checksum_conflict'];
            }
            $existing = RewardPilotParticipant::where('policy_version_id', $policy->id)->where('user_id', $participant->id)->lockForUpdate()->first();
            if ($existing?->state === 'approved') {
                return ['ok' => true, 'reason' => 'already_approved', 'participant' => $existing];
            }
            $limit = (int) $safety['pilot_participant_limit'];
            $approved = RewardPilotParticipant::where('policy_version_id', $policy->id)->where('state', 'approved')->count();
            if ($approved >= $limit) {
                $this->event($policy, $participant, $actor, 'cohort_limit_denied', 'pilot_participant_limit_exceeded', ['limit' => $limit, 'approved' => $approved]);
                return ['ok' => false, 'reason' => 'pilot_participant_limit_exceeded'];
            }
            if ($existing) {
                $existing->forceFill(['state' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'revoked_by' => null, 'revoked_at' => null])->save();
                $record = $existing;
            } else {
                $record = RewardPilotParticipant::create(['policy_version_id' => $policy->id, 'user_id' => $participant->id, 'state' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()]);
            }
            $this->event($policy, $participant, $actor, 'cohort_participant_approved', 'owner_approved', ['participant_id' => $participant->id]);
            $this->audits->record($actor, 'reward_safety.participant_approved', $record::class, $record->id, [], $record->toArray(), 'pilot_participant_approved', $reason, $correlationId, 'reward-pilot-participant:'.$policy->id.':'.$participant->id);

            return ['ok' => true, 'reason' => 'approved', 'participant' => $record];
        }, 3);
    }

    private function event(RewardProgramPolicyVersion $policy, User $participant, User $actor, string $type, string $reason, array $context): void
    {
        RewardSafetyEvent::create(['policy_version_id' => $policy->id, 'user_id' => $participant->id, 'actor_id' => $actor->id, 'event_type' => $type, 'operation' => 'pilot_cohort', 'reason_code' => $reason, 'points' => 0, 'liability_ore' => 0, 'context' => $context, 'created_at' => now()]);
    }

    private function authorizeOwner(User $actor): void
    {
        if (! $actor->can('rewards.approve') || ! $actor->hasRole('owner')) {
            throw new AuthorizationException('REWARDS_OWNER_PERMISSION_DENIED');
        }
    }
}
