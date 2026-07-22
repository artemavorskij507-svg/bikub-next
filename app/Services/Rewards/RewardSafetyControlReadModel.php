<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardAdminAudit;
use App\Models\RewardPilotParticipant;
use App\Models\RewardProgramMonthlyBudget;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use App\Models\RewardUserMonthlyEarningCounter;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class RewardSafetyControlReadModel
{
    private const TABLES = [
        'reward_program_policy_versions',
        'reward_program_safety_states',
        'reward_program_monthly_budgets',
        'reward_user_monthly_earning_counters',
        'reward_pilot_participants',
        'reward_safety_events',
        'reward_admin_audits',
        'users',
    ];

    public function __construct(
        private readonly RewardProgramPolicyResolver $policies,
        private readonly RewardSafetyContract $contracts,
    ) {
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        $missing = array_values(array_filter(self::TABLES, fn (string $table): bool => ! Schema::hasTable($table)));
        if ($missing !== []) {
            return $this->emptySnapshot('unavailable', 'Safety storage unavailable; runtime must remain fail closed.', $missing);
        }

        try {
            $resolved = $this->policies->resolve();
        } catch (Throwable) {
            return $this->emptySnapshot('unavailable', 'Policy resolution unavailable; runtime must remain fail closed.');
        }

        $policy = $resolved['policy'];
        if (! $policy) {
            $empty = $this->emptySnapshot('empty', 'No active database policy. Safety controls have no active scope.');
            $empty['source'] = (string) $resolved['source'];
            return $empty;
        }

        $anomalies = [];
        $safety = null;
        $expectedChecksum = null;
        try {
            $safety = $this->contracts->safety($policy->rules ?? []);
            $expectedChecksum = $this->contracts->checksum($policy->rules ?? []);
        } catch (Throwable) {
            $anomalies[] = 'Safety contract is invalid';
        }

        $state = RewardProgramSafetyState::query()
            ->where('policy_version_id', $policy->id)
            ->with('changedBy:id,name,email')
            ->first();
        if (! $state) {
            $anomalies[] = 'Safety state missing';
        }

        $checksumMatches = $state && is_string($expectedChecksum)
            && is_string($state->contract_checksum)
            && hash_equals($expectedChecksum, $state->contract_checksum);
        if ($state && is_string($expectedChecksum) && ! $checksumMatches) {
            $anomalies[] = 'Contract checksum conflict';
        }

        $timezone = is_array($safety) && is_string($safety['budget_timezone'] ?? null)
            ? $safety['budget_timezone'] : 'UTC';
        $period = now($timezone)->startOfMonth()->toDateString();
        $configuredBudget = (int) ($policy->rules['program_budget_monthly_ore'] ?? 0);
        $budgetRow = RewardProgramMonthlyBudget::query()
            ->where('policy_version_id', $policy->id)->whereDate('period_start', $period)->first();
        $storedLimit = $budgetRow ? (int) $budgetRow->budget_limit_ore : $configuredBudget;
        $used = $budgetRow ? (int) $budgetRow->liability_ore_used : 0;
        if ($budgetRow && $storedLimit !== $configuredBudget) {
            $anomalies[] = 'Monthly budget contract conflict';
        }
        if ($budgetRow && $used > $storedLimit) {
            $anomalies[] = 'Monthly budget usage exceeds its stored limit';
        }

        $configuredUserLimit = (int) ($safety['per_user_monthly_earning_cap_points'] ?? 0);
        $counterQuery = RewardUserMonthlyEarningCounter::query()
            ->where('policy_version_id', $policy->id)->whereDate('period_start', $period);
        $counterCount = (clone $counterQuery)->count();
        $pointsIssued = (int) (clone $counterQuery)->sum('points_issued');
        $highestIssued = (int) ((clone $counterQuery)->max('points_issued') ?? 0);
        $atOrOver = $configuredUserLimit > 0
            ? (clone $counterQuery)->where('points_issued', '>=', $configuredUserLimit)->count() : 0;
        $capConflicts = $configuredUserLimit > 0
            ? (clone $counterQuery)->where('points_limit', '!=', $configuredUserLimit)->count() : $counterCount;
        $capExceeded = (clone $counterQuery)->whereColumn('points_issued', '>', 'points_limit')->count();
        if ($capConflicts > 0) $anomalies[] = 'Per-user cap contract conflict';
        if ($capExceeded > 0) $anomalies[] = 'Per-user cap exceeded';

        $participants = RewardPilotParticipant::query()
            ->where('policy_version_id', $policy->id)->where('state', 'approved')
            ->orderByDesc('approved_at')->get();
        $participantUsers = $this->users($participants->pluck('user_id')->merge($participants->pluck('approved_by'))->all());
        $participantRows = $participants->map(fn (RewardPilotParticipant $participant): array => [
            'user_id' => (int) $participant->user_id,
            'name' => $participantUsers[$participant->user_id]?->name ?? 'User #'.$participant->user_id,
            'email' => $participantUsers[$participant->user_id]?->email,
            'approved_by' => $participantUsers[$participant->approved_by]?->name ?? 'User #'.$participant->approved_by,
            'approved_at' => $participant->approved_at,
        ])->all();
        $participantLimit = (int) ($safety['pilot_participant_limit'] ?? 0);
        if ($participantLimit > 0 && count($participantRows) > $participantLimit) {
            $anomalies[] = 'Approved cohort exceeds policy limit';
        }

        $events = RewardSafetyEvent::query()->where('policy_version_id', $policy->id)
            ->latest('created_at')->limit(25)->get();
        $eventUsers = $this->users($events->pluck('user_id')->merge($events->pluck('actor_id'))->all());
        $eventRows = $events->map(fn (RewardSafetyEvent $event): array => [
            'event_type' => $event->event_type, 'operation' => $event->operation,
            'reason_code' => $event->reason_code, 'points' => (int) $event->points,
            'liability_ore' => (int) $event->liability_ore,
            'user' => $event->user_id ? ($eventUsers[$event->user_id]?->name ?? 'User #'.$event->user_id) : null,
            'actor' => $event->actor_id ? ($eventUsers[$event->actor_id]?->name ?? 'User #'.$event->actor_id) : null,
            'context' => $event->context ?? [], 'created_at' => $event->created_at,
        ])->all();

        $audits = RewardAdminAudit::query()->where('action', 'like', 'reward_safety.%')
            ->with('actor:id,name,email')->latest('created_at')->limit(25)->get()
            ->map(fn (RewardAdminAudit $audit): array => [
                'action' => $audit->action, 'reason_code' => $audit->reason_code,
                'actor' => $audit->actor?->name ?? 'User #'.$audit->actor_id,
                'entity_type' => class_basename($audit->entity_type), 'entity_id' => $audit->entity_id,
                'correlation_id' => $audit->correlation_id,
                'created_at' => $audit->created_at ? Carbon::parse((string) $audit->created_at) : null,
            ])->all();

        return [
            'status' => $anomalies === [] ? 'healthy' : 'anomaly', 'fail_closed' => ! $state || ! $checksumMatches,
            'message' => $anomalies === [] ? 'Safety evidence is internally consistent.' : 'Review evidence; no corrective action is available here.',
            'missing_tables' => [], 'source' => (string) $resolved['source'],
            'policy' => ['id' => $policy->id, 'version' => (int) $policy->version, 'state' => $policy->state, 'effective_from' => $policy->effective_from],
            'contract' => ['valid' => is_array($safety), 'checksum_matches' => (bool) $checksumMatches, 'expected_checksum' => $expectedChecksum, 'stored_checksum' => $state?->contract_checksum],
            'state' => $state ? ['engaged' => (bool) $state->kill_switch_engaged, 'generation' => (int) $state->generation, 'reason' => $state->reason_code, 'actor' => $state->changedBy?->name ?? 'User #'.$state->changed_by, 'changed_at' => $state->changed_at] : null,
            'period' => ['start' => $period, 'timezone' => $timezone],
            'budget' => ['limit_ore' => $storedLimit, 'configured_limit_ore' => $configuredBudget, 'used_ore' => $used, 'remaining_ore' => max(0, $storedLimit - $used), 'points_issued' => (int) ($budgetRow?->points_issued ?? 0), 'grants_issued' => (int) ($budgetRow?->grants_issued ?? 0)],
            'user_cap' => ['limit_points' => $configuredUserLimit, 'users' => $counterCount, 'points_issued' => $pointsIssued, 'highest_issued' => $highestIssued, 'at_or_over' => $atOrOver],
            'cohort' => ['enforced' => (bool) ($safety['pilot_cohort_enforced'] ?? false), 'approved' => count($participantRows), 'limit' => $participantLimit, 'participants' => $participantRows],
            'events' => $eventRows, 'audits' => $audits, 'anomalies' => array_values(array_unique($anomalies)),
        ];
    }

    /** @return array<int, User> */
    private function users(array $ids): array
    {
        return User::query()->whereIn('id', array_values(array_filter(array_unique($ids))))->get()->keyBy('id')->all();
    }

    /** @return array<string, mixed> */
    private function emptySnapshot(string $status, string $message, array $missing = []): array
    {
        return [
            'status' => $status, 'fail_closed' => true, 'message' => $message, 'missing_tables' => $missing,
            'source' => 'unavailable', 'policy' => null,
            'contract' => ['valid' => false, 'checksum_matches' => false, 'expected_checksum' => null, 'stored_checksum' => null],
            'state' => null, 'period' => null,
            'budget' => ['limit_ore' => 0, 'configured_limit_ore' => 0, 'used_ore' => 0, 'remaining_ore' => 0, 'points_issued' => 0, 'grants_issued' => 0],
            'user_cap' => ['limit_points' => 0, 'users' => 0, 'points_issued' => 0, 'highest_issued' => 0, 'at_or_over' => 0],
            'cohort' => ['enforced' => false, 'approved' => 0, 'limit' => 0, 'participants' => []],
            'events' => [], 'audits' => [], 'anomalies' => [],
        ];
    }
}
