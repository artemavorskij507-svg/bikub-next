<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\OrderPriceQuote;
use App\Models\RewardProgramPolicyVersion;
use App\Services\Finance\AcceptedQuoteAllocationSnapshotService;
use Throwable;

/**
 * Fail-closed eligibility resolver for completed-order earning.
 *
 * Every input is verified against trusted sources. Missing or invalid truth
 * returns a stable reason; it NEVER awards. The trusted accepted-allocation
 * snapshot is the only source of eligible amount (never quote.breakdown).
 */
final class CompletedOrderEarningEligibilityService
{
    public function __construct(
        private readonly RewardProgramPolicyResolver $policyResolver,
        private readonly AcceptedQuoteAllocationSnapshotService $snapshotService,
    ) {
    }

    /**
     * @return array{
     *     ok: bool,
     *     reason?: string,
     *     policy?: RewardProgramPolicyVersion,
     *     rules?: array,
     *     snapshot?: \App\Models\OrderPriceQuoteAllocationSnapshot,
     *     eligible_amount_ore?: int,
     *     points_awarded?: int,
     *     proof_id?: int,
     * }
     */
    public function resolve(Order $order): array
    {
        if ($order->status->value !== 'completed') {
            return ['ok' => false, 'reason' => 'order_not_completed'];
        }

        $customer = $order->customer;
        if ($customer === null) {
            return ['ok' => false, 'reason' => 'customer_missing'];
        }

        $proof = $this->finalProof($order);
        if ($proof === null) {
            return ['ok' => false, 'reason' => 'completion_proof_not_accepted'];
        }
        if ($proof->status === 'disputed') {
            return ['ok' => false, 'reason' => 'completion_disputed'];
        }
        if ($proof->status !== 'accepted' || $proof->accepted_at === null) {
            return ['ok' => false, 'reason' => 'completion_proof_not_accepted'];
        }

        $policyResult = $this->policyResolver->resolve();
        if (($policyResult['source'] ?? null) !== 'database_policy' || empty($policyResult['policy'])) {
            return ['ok' => false, 'reason' => 'no_active_policy'];
        }
        /** @var RewardProgramPolicyVersion $policy */
        $policy = $policyResult['policy'];
        $rules = $policy->rules ?? [];
        if (empty($rules['program_enabled'])) {
            return ['ok' => false, 'reason' => 'program_disabled'];
        }
        if (empty($rules['earning_enabled'])) {
            return ['ok' => false, 'reason' => 'earning_disabled'];
        }

        $quote = $order->latestPriceQuote();
        if (! $quote instanceof OrderPriceQuote) {
            return ['ok' => false, 'reason' => 'trusted_snapshot_missing'];
        }

        $trusted = $this->snapshotService->resolveTrustedForAcceptedQuote($order, $quote);
        if (! $trusted['ok']) {
            return ['ok' => false, 'reason' => $trusted['reason']]; // trusted_snapshot_missing | snapshot_checksum_invalid | ...
        }
        $snapshot = $trusted['snapshot'];

        $eligibleAmountOre = (int) $snapshot->eligible_bikube_owned_amount_ore;

        $minOre = (int) ($rules['minimum_order_ore'] ?? 0);
        if ($eligibleAmountOre < $minOre) {
            return ['ok' => false, 'reason' => 'below_minimum_order'];
        }

        $points = $this->calculatePoints($eligibleAmountOre, $rules);
        if ($points <= 0) {
            return ['ok' => false, 'reason' => 'zero_points'];
        }

        return [
            'ok' => true,
            'policy' => $policy,
            'rules' => $rules,
            'snapshot' => $snapshot,
            'eligible_amount_ore' => $eligibleAmountOre,
            'points_awarded' => $points,
            'proof_id' => $proof->id,
        ];
    }

    /**
     * The latest final completion proof (any status) for the order. The caller
     * decides accepted / disputed / not-accepted.
     */
    private function finalProof(Order $order): ?OrderCompletionProof
    {
        /** @var OrderCompletionProof|null $proof */
        $proof = $order->completionProofs()
            ->where('proof_type', 'text')
            ->latest('accepted_at')
            ->first();

        return $proof;
    }

    /**
     * floor(eligible_amount_ore / 100) * points_per_nok + points_per_completed_order
     * No fractional NOK points. Zero eligible amount can still earn the bonus when
     * the policy permits (minimum_order_ore = 0).
     */
    public function calculatePoints(int $eligibleAmountOre, array $rules): int
    {
        $pointsPerNok = (int) ($rules['points_per_nok'] ?? 0);
        $completionBonus = (int) ($rules['points_per_completed_order'] ?? 0);

        $nok = intdiv($eligibleAmountOre, 100); // floor to whole NOK, integer øre
        $points = ($nok * $pointsPerNok) + $completionBonus;

        return $points;
    }
}
