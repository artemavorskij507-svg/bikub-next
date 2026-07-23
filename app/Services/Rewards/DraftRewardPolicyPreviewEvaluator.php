<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\OrderPriceQuote;
use App\Models\RewardProgramMonthlyBudget;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardUserMonthlyEarningCounter;
use App\Services\Finance\AcceptedQuoteAllocationSnapshotService;
use Throwable;

/**
 * A deliberately unwired, read-only rehearsal of a supplied draft policy.
 * It never resolves, activates, reserves, grants, logs, or changes accounting.
 */
final class DraftRewardPolicyPreviewEvaluator
{
    public function __construct(
        private readonly AcceptedQuoteAllocationSnapshotService $snapshots,
        private readonly RewardSafetyContract $contracts,
    ) {
    }

    /**
     * @return array{
     *   would_earn:bool, blocked_reason:?string, calculated_points:int,
     *   budget_decision:array<string,bool|int|string|null>,
     *   per_user_cap_decision:array<string,bool|int|string|null>,
     *   cohort_decision:array<string,bool|string|null>,
     *   kill_switch_decision:array<string,bool|string|null>,
     *   provenance:array<string,int|string|null>
     * }
     */
    public function evaluate(
        RewardProgramPolicyVersion $draft,
        Order $order,
        RewardProgramSafetyState $safetyState,
        bool $existingCohortMembership,
    ): array {
        $result = $this->emptyResult($draft, $order, $safetyState, $existingCohortMembership);

        if (($order->status->value ?? $order->status) !== 'completed') {
            return $this->blocked($result, 'order_not_completed');
        }
        if ((int) $order->customer_id <= 0) {
            return $this->blocked($result, 'customer_missing');
        }

        /** @var OrderCompletionProof|null $proof */
        $proof = $order->completionProofs()
            ->where('proof_type', 'text')
            ->latest('id')
            ->first();
        if (! $proof
            || $proof->status !== 'accepted'
            || $proof->accepted_at === null
            || (int) $proof->reviewed_by_customer_id !== (int) $order->customer_id) {
            return $this->blocked($result, 'customer_final_proof_not_accepted');
        }
        $result['provenance']['completion_proof_id'] = (int) $proof->id;

        if (! is_string($draft->state) || $draft->state !== 'draft') {
            return $this->blocked($result, 'policy_not_draft');
        }


        $rules = $draft->rules ?? [];
        try {
            $safety = $this->contracts->safety($rules);
            $contractChecksum = $this->contracts->checksum($rules);
        } catch (Throwable) {
            return $this->blocked($result, 'draft_policy_contract_invalid');
        }
        $result['provenance']['safety_contract_checksum'] = $contractChecksum;

        if (empty($rules['program_enabled'])) {
            return $this->blocked($result, 'program_disabled');
        }
        if (empty($rules['earning_enabled'])) {
            return $this->blocked($result, 'earning_disabled');
        }

        $quote = $order->latestPriceQuote();
        if (! $quote instanceof OrderPriceQuote) {
            return $this->blocked($result, 'trusted_snapshot_missing');
        }
        $trusted = $this->snapshots->resolveTrustedForAcceptedQuote($order, $quote);
        if (! ($trusted['ok'] ?? false)) {
            return $this->blocked($result, (string) ($trusted['reason'] ?? 'trusted_snapshot_missing'));
        }
        $snapshot = $trusted['snapshot'];
        if ((int) $snapshot->accepted_by_user_id !== (int) $order->customer_id || $snapshot->accepted_at === null) {
            return $this->blocked($result, 'accepted_quote_not_customer_accepted');
        }
        $result['provenance']['accepted_quote_id'] = (int) $quote->id;
        $result['provenance']['allocation_snapshot_id'] = (int) $snapshot->id;
        $result['provenance']['allocation_snapshot_checksum'] = (string) $snapshot->checksum;

        $eligibleOre = (int) $snapshot->eligible_bikube_owned_amount_ore;
        if ($eligibleOre < (int) $rules['minimum_order_ore']) {
            return $this->blocked($result, 'below_minimum_order');
        }
        $points = (intdiv($eligibleOre, 100) * (int) $rules['points_per_nok'])
            + (int) $rules['points_per_completed_order'];
        $result['calculated_points'] = $points;
        if ($points <= 0) {
            return $this->blocked($result, 'zero_points');
        }

        if ((int) $safetyState->policy_version_id !== (int) $draft->id) {
            return $this->blocked($result, 'safety_state_policy_mismatch');
        }
        if (! is_string($safetyState->contract_checksum) || ! hash_equals($contractChecksum, $safetyState->contract_checksum)) {
            return $this->blocked($result, 'safety_contract_checksum_conflict');
        }

        $killAllowed = ! ((bool) $safetyState->kill_switch_engaged && $safety['kill_switch']['new_earnings'] === 'block');
        $result['kill_switch_decision'] = [
            'allowed' => $killAllowed,
            'reason' => $killAllowed ? 'allowed' : 'kill_switch_engaged',
            'engaged' => (bool) $safetyState->kill_switch_engaged,
            'operation' => 'new_earnings',
        ];

        $cohortAllowed = ! $safety['pilot_cohort_enforced'] || $existingCohortMembership;
        $result['cohort_decision'] = [
            'allowed' => $cohortAllowed,
            'reason' => $cohortAllowed ? 'allowed' : 'pilot_participant_not_approved',
            'enforced' => (bool) $safety['pilot_cohort_enforced'],
            'existing_member' => $existingCohortMembership,
        ];

        $rate = (int) $rules['points_per_nok_redemption'];
        $liabilityOre = intdiv(($points * 100) + $rate - 1, $rate);
        $period = now($safety['budget_timezone'])->startOfMonth()->toDateString();
        $budgetUsed = (int) (RewardProgramMonthlyBudget::query()
            ->where('policy_version_id', $draft->id)->where('period_start', $period)
            ->value('liability_ore_used') ?? 0);
        $budgetLimit = (int) $rules['program_budget_monthly_ore'];
        $budgetAllowed = $budgetUsed + $liabilityOre <= $budgetLimit;
        $result['budget_decision'] = [
            'allowed' => $budgetAllowed,
            'reason' => $budgetAllowed ? 'allowed' : 'monthly_budget_exceeded',
            'period_start' => $period,
            'liability_ore' => $liabilityOre,
            'limit_ore' => $budgetLimit,
            'used_ore' => $budgetUsed,
            'projected_ore' => $budgetUsed + $liabilityOre,
        ];

        $userUsed = (int) (RewardUserMonthlyEarningCounter::query()
            ->where('policy_version_id', $draft->id)->where('user_id', $order->customer_id)
            ->where('period_start', $period)->value('points_issued') ?? 0);
        $userLimit = (int) $safety['per_user_monthly_earning_cap_points'];
        $userAllowed = $userUsed + $points <= $userLimit;
        $result['per_user_cap_decision'] = [
            'allowed' => $userAllowed,
            'reason' => $userAllowed ? 'allowed' : 'per_user_monthly_earning_cap_exceeded',
            'limit_points' => $userLimit,
            'used_points' => $userUsed,
            'projected_points' => $userUsed + $points,
        ];

        foreach (['kill_switch_decision', 'cohort_decision', 'per_user_cap_decision', 'budget_decision'] as $decision) {
            if (! $result[$decision]['allowed']) {
                return $this->blocked($result, (string) $result[$decision]['reason']);
            }
        }

        $result['would_earn'] = true;
        return $result;
    }

    private function emptyResult(RewardProgramPolicyVersion $draft, Order $order, RewardProgramSafetyState $state, bool $member): array
    {
        return [
            'would_earn' => false,
            'blocked_reason' => null,
            'calculated_points' => 0,
            'budget_decision' => ['allowed' => false, 'reason' => 'not_evaluated', 'period_start' => null, 'liability_ore' => 0, 'limit_ore' => 0, 'used_ore' => 0, 'projected_ore' => 0],
            'per_user_cap_decision' => ['allowed' => false, 'reason' => 'not_evaluated', 'limit_points' => 0, 'used_points' => 0, 'projected_points' => 0],
            'cohort_decision' => ['allowed' => false, 'reason' => 'not_evaluated', 'enforced' => false, 'existing_member' => $member],
            'kill_switch_decision' => ['allowed' => false, 'reason' => 'not_evaluated', 'engaged' => (bool) $state->kill_switch_engaged, 'operation' => 'new_earnings'],
            'provenance' => [
                'policy_version_id' => $draft->id ? (int) $draft->id : null,
                'order_id' => $order->id ? (int) $order->id : null,
                'completion_proof_id' => null,
                'accepted_quote_id' => null,
                'allocation_snapshot_id' => null,
                'allocation_snapshot_checksum' => null,
                'safety_state_id' => $state->id ? (int) $state->id : null,
                'safety_contract_checksum' => null,
                'safety_generation' => (int) $state->generation,
            ],
        ];
    }

    private function blocked(array $result, string $reason): array
    {
        $result['blocked_reason'] = $reason;
        return $result;
    }
}
