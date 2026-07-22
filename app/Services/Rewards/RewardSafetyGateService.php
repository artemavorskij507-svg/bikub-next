<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardPilotParticipant;
use App\Models\RewardProgramMonthlyBudget;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use App\Models\RewardUserMonthlyEarningCounter;
use Illuminate\Support\Facades\DB;
use Throwable;

final class RewardSafetyGateService
{
    public function __construct(private readonly RewardSafetyContract $contracts)
    {
    }

    /** @return array{ok:bool,reason:string,liability_ore?:int,period_start?:string} */
    public function reserveEarning(RewardProgramPolicyVersion $policy, int $userId, int $points, int $orderId): array
    {
        if ($userId <= 0 || $points <= 0 || $orderId <= 0) {
            return ['ok' => false, 'reason' => 'safety_request_invalid'];
        }
        try {
            $rules = $policy->rules ?? [];
            $safety = $this->contracts->safety($rules);
            $checksum = $this->contracts->checksum($rules);
        } catch (Throwable) {
            return ['ok' => false, 'reason' => 'safety_contract_invalid'];
        }

        return DB::transaction(function () use ($policy, $userId, $points, $orderId, $rules, $safety, $checksum): array {
            $state = RewardProgramSafetyState::where('policy_version_id', $policy->id)->lockForUpdate()->first();
            if (! $state) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'safety_state_missing', $points, 0, $orderId);
            }
            if (! is_string($state->contract_checksum) || ! hash_equals($state->contract_checksum, $checksum)) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'safety_contract_checksum_conflict', $points, 0, $orderId);
            }

            $reservationKey = 'completed-order:'.$orderId;
            $existing = RewardSafetyEvent::query()
                ->where('policy_version_id', $policy->id)
                ->where('idempotency_key', $reservationKey)
                ->where('event_type', 'earning_safety_reserved')
                ->first();
            if ($existing) {
                if ((int) $existing->user_id !== $userId || (int) $existing->points !== $points) {
                    return $this->deny($policy->id, $userId, 'new_earnings', 'earning_safety_reservation_conflict', $points, 0, $orderId);
                }
                $period = $existing->context['period_start'] ?? null;
                if (! is_string($period) || $period === '') {
                    return $this->deny($policy->id, $userId, 'new_earnings', 'earning_safety_reservation_corrupt', $points, 0, $orderId);
                }

                return [
                    'ok' => true,
                    'reason' => 'safety_already_reserved',
                    'liability_ore' => (int) $existing->liability_ore,
                    'period_start' => $period,
                    'generation' => (int) $state->generation,
                    'contract_checksum' => $checksum,
                ];
            }

            if ($state->kill_switch_engaged && $safety['kill_switch']['new_earnings'] === 'block') {
                return $this->deny($policy->id, $userId, 'new_earnings', 'kill_switch_engaged', $points, 0, $orderId);
            }
            if ($safety['pilot_cohort_enforced'] && ! RewardPilotParticipant::where('policy_version_id', $policy->id)->where('user_id', $userId)->where('state', 'approved')->exists()) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'pilot_participant_not_approved', $points, 0, $orderId);
            }

            $rate = $rules['points_per_nok_redemption'] ?? null;
            if (! is_int($rate) || $rate <= 0 || $safety['budget_liability_rounding'] !== 'ceil') {
                return $this->deny($policy->id, $userId, 'new_earnings', 'safety_liability_contract_invalid', $points, 0, $orderId);
            }
            $liabilityOre = intdiv(($points * 100) + $rate - 1, $rate);
            $period = now($safety['budget_timezone'])->startOfMonth()->toDateString();
            $budgetLimit = (int) $rules['program_budget_monthly_ore'];
            $userLimit = (int) $safety['per_user_monthly_earning_cap_points'];

            RewardProgramMonthlyBudget::query()->insertOrIgnore(['policy_version_id' => $policy->id, 'period_start' => $period, 'budget_limit_ore' => $budgetLimit, 'liability_ore_used' => 0, 'points_issued' => 0, 'grants_issued' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $budget = RewardProgramMonthlyBudget::where('policy_version_id', $policy->id)->where('period_start', $period)->lockForUpdate()->firstOrFail();
            if ((int) $budget->budget_limit_ore !== $budgetLimit) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'monthly_budget_contract_conflict', $points, $liabilityOre, $orderId);
            }

            RewardUserMonthlyEarningCounter::query()->insertOrIgnore(['policy_version_id' => $policy->id, 'user_id' => $userId, 'period_start' => $period, 'points_limit' => $userLimit, 'points_issued' => 0, 'liability_ore_used' => 0, 'grants_issued' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $user = RewardUserMonthlyEarningCounter::where('policy_version_id', $policy->id)->where('user_id', $userId)->where('period_start', $period)->lockForUpdate()->firstOrFail();
            if ((int) $user->points_limit !== $userLimit) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'per_user_cap_contract_conflict', $points, $liabilityOre, $orderId);
            }
            if ((int) $user->points_issued + $points > $userLimit) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'per_user_monthly_earning_cap_exceeded', $points, $liabilityOre, $orderId);
            }
            if ((int) $budget->liability_ore_used + $liabilityOre > $budgetLimit) {
                return $this->deny($policy->id, $userId, 'new_earnings', 'monthly_budget_exceeded', $points, $liabilityOre, $orderId);
            }

            $budget->liability_ore_used += $liabilityOre;
            $budget->points_issued += $points;
            $budget->grants_issued++;
            $budget->save();
            $user->points_issued += $points;
            $user->liability_ore_used += $liabilityOre;
            $user->grants_issued++;
            $user->save();
            RewardSafetyEvent::create(['policy_version_id' => $policy->id, 'user_id' => $userId, 'idempotency_key' => $reservationKey, 'event_type' => 'earning_safety_reserved', 'operation' => 'new_earnings', 'reason_code' => 'safety_reserved', 'points' => $points, 'liability_ore' => $liabilityOre, 'context' => ['order_reference' => $orderId, 'period_start' => $period], 'created_at' => now()]);

            return [
                'ok' => true,
                'reason' => 'safety_reserved',
                'liability_ore' => $liabilityOre,
                'period_start' => $period,
                'generation' => (int) $state->generation,
                'contract_checksum' => $checksum,
            ];
        }, 3);
    }

    private function deny(int $policyId, int $userId, string $operation, string $reason, int $points, int $liabilityOre, int $orderId): array
    {
        RewardSafetyEvent::create(['policy_version_id' => $policyId, 'user_id' => $userId, 'event_type' => 'safety_gate_denied', 'operation' => $operation, 'reason_code' => $reason, 'points' => $points, 'liability_ore' => $liabilityOre, 'context' => ['order_reference' => $orderId], 'created_at' => now()]);

        return ['ok' => false, 'reason' => $reason];
    }
}
