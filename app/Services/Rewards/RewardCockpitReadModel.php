<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramMonthlyBudget;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\User;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Display-only read model for the Owner Cockpit.
 *
 * Surfaces the *draft or active* Reward Program policy and the persisted
 * safety state so the owner can observe readiness truthfully — even when no
 * policy is ACTIVE. This intentionally does NOT reuse the runtime
 * RewardProgramPolicyResolver (which only honours an active policy) and does
 * NOT alter earning/redemption/quote/order behaviour, gates, migrations,
 * policy rows, or production data.
 */
final class RewardCockpitReadModel
{
    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        $policy = $this->activeOrDraftPolicy();
        if (! $policy) {
            return $this->empty('No Reward Program policy exists yet.');
        }

        $state = RewardProgramSafetyState::query()
            ->where('policy_version_id', $policy->id)
            ->with('changedBy:id,name,email')
            ->first();

        $rules = (array) ($policy->rules ?? []);
        $safety = (array) ($rules['safety'] ?? []);

        $timezone = is_string($safety['budget_timezone'] ?? null) ? $safety['budget_timezone'] : 'Europe/Oslo';
        $period = now($timezone)->startOfMonth()->toDateString();

        $configuredBudget = (int) ($rules['program_budget_monthly_ore'] ?? 0);
        $budgetRow = RewardProgramMonthlyBudget::query()
            ->where('policy_version_id', $policy->id)
            ->whereDate('period_start', $period)
            ->first();
        $storedLimit = $budgetRow ? (int) $budgetRow->budget_limit_ore : $configuredBudget;
        $used = $budgetRow ? (int) $budgetRow->liability_ore_used : 0;

        $participantLimit = (int) ($safety['pilot_participant_limit'] ?? 0);
        $approvedCohort = (int) \App\Models\RewardPilotParticipant::query()
            ->where('policy_version_id', $policy->id)
            ->where('state', 'approved')
            ->count();

        $actorName = static fn (?int $id): ?string => $id ? (User::query()->where('id', $id)->value('name') ?? 'User #'.$id) : null;

        return [
            'has_policy' => true,
            'policy' => [
                'id' => (int) $policy->id,
                'version' => (int) $policy->version,
                'state' => (string) $policy->state,
                'is_active' => $policy->state === 'active',
                'effective_from' => $policy->effective_from,
                'created_by' => $actorName($policy->created_by),
            ],
            'program_enabled' => (bool) ($rules['program_enabled'] ?? false),
            'earning_enabled' => (bool) ($rules['earning_enabled'] ?? false),
            'redemption_enabled' => (bool) ($rules['redemption_enabled'] ?? false),
            'referrals_enabled' => (bool) ($rules['referrals_enabled'] ?? false),
            'monthly_budget_ore' => $storedLimit,
            'monthly_budget_used_ore' => $used,
            'monthly_budget_remaining_ore' => max(0, $storedLimit - $used),
            'per_user_monthly_cap_points' => (int) ($safety['per_user_monthly_earning_cap_points'] ?? 0),
            'cohort_limit' => $participantLimit,
            'cohort_approved' => $approvedCohort,
            'cohort_enforced' => (bool) ($safety['pilot_cohort_enforced'] ?? false),
            'kill_switch' => [
                'engaged' => $state ? (bool) $state->kill_switch_engaged : true,
                'generation' => $state ? (int) $state->generation : 0,
                'reason' => $state?->reason_code,
                'changed_by' => $state ? ($state->changedBy?->name ?? $actorName($state->changed_by)) : null,
                'changed_at' => $state?->changed_at,
            ],
            'contract_checksum' => $state?->contract_checksum,
        ];
    }

    private function activeOrDraftPolicy(): ?RewardProgramPolicyVersion
    {
        try {
            // Draft takes priority for observation: the owner must see the
            // configured-but-not-active program truthfully.
            $draft = RewardProgramPolicyVersion::query()
                ->where('state', 'draft')
                ->orderByDesc('id')
                ->first();
            if ($draft) {
                return $draft;
            }

            return RewardProgramPolicyVersion::query()
                ->where('state', 'active')
                ->orderByDesc('effective_from')
                ->first();
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    private function empty(string $message): array
    {
        return [
            'has_policy' => false,
            'message' => $message,
            'policy' => null,
            'program_enabled' => false,
            'earning_enabled' => false,
            'redemption_enabled' => false,
            'referrals_enabled' => false,
            'monthly_budget_ore' => 0,
            'monthly_budget_used_ore' => 0,
            'monthly_budget_remaining_ore' => 0,
            'per_user_monthly_cap_points' => 0,
            'cohort_limit' => 0,
            'cohort_approved' => 0,
            'cohort_enforced' => false,
            'kill_switch' => ['engaged' => false, 'generation' => 0, 'reason' => null, 'changed_by' => null, 'changed_at' => null],
            'contract_checksum' => null,
        ];
    }
}
