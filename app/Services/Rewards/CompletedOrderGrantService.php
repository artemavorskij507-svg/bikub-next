<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\RewardCompletedOrderGrant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Creates exactly one pending completed-order earning grant from trusted truth.
 *
 * Atomic: locks the order, re-resolves eligibility inside the transaction,
 * and inserts one grant with its immutable policy + eligibility snapshots.
 * No RewardLoyaltyBalance / RewardPointLedger / Order / Quote / Payment mutation.
 *
 * Idempotent: repeated identical calls return the same persisted grant
 * (unique earning_event_key). A policy change after the first award does not
 * create another grant. Concurrent identical calls create one row (unique
 * constraint). A divergent re-call with a different points value fails closed.
 */
final class CompletedOrderGrantService
{
    public function __construct(
        private readonly CompletedOrderEarningEligibilityService $eligibility,
        private readonly RewardSafetyGateService $safetyGate,
    ) {
    }

    /**
     * @return array{
     *     ok: bool,
     *     reason?: string,
     *     grant?: RewardCompletedOrderGrant,
     *     created?: bool,
     * }
     */
    public function createPendingGrant(Order $order, ?User $actor = null): array
    {
        if (! config('reward_benefits.activation_enabled', false)
            || ! config('rewards.auto_triggers_enabled', false)
            || ! config('rewards.order_points_enabled', false)) {
            return ['ok' => false, 'reason' => 'production_rollout_disabled'];
        }

        $eventKey = RewardCompletedOrderGrant::earningEventKey((int) $order->id);

        // Fast path: already recorded.
        $existing = RewardCompletedOrderGrant::where('earning_event_key', $eventKey)->first();
        if ($existing instanceof RewardCompletedOrderGrant) {
            return ['ok' => true, 'reason' => 'already_recorded', 'grant' => $existing, 'created' => false];
        }

        return DB::transaction(function () use ($order, $eventKey): array {
            // Lock the order row (defensive; prevents races on re-resolve).
            $lockedOrder = Order::lockForUpdate()->find($order->id);
            if (! $lockedOrder instanceof Order) {
                return ['ok' => false, 'reason' => 'order_missing'];
            }
            $existing = RewardCompletedOrderGrant::where('earning_event_key', $eventKey)->first();
            if ($existing instanceof RewardCompletedOrderGrant) {
                return ['ok' => true, 'reason' => 'already_recorded', 'grant' => $existing, 'created' => false];
            }

            // Re-resolve eligibility inside the transaction (trust, not cache).
            $result = $this->eligibility->resolve($lockedOrder);
            if (! $result['ok']) {
                return ['ok' => false, 'reason' => $result['reason']];
            }

            $policy = $result['policy'];
            $snapshot = $result['snapshot'];
            $points = (int) $result['points_awarded'];
            $eligible = (int) $result['eligible_amount_ore'];
            $policySnapshot = $policy->auditState();
            $rules = $policySnapshot['rules'] ?? null;
            if (! is_array($rules) || ! array_key_exists('pending_days', $rules) || ! array_key_exists('expiry_days', $rules)
                || ! is_int($rules['pending_days']) || ! is_int($rules['expiry_days'])
                || $rules['pending_days'] < 0 || $rules['expiry_days'] <= $rules['pending_days']) {
                return ['ok' => false, 'reason' => 'invalid_policy_snapshot_rules'];
            }
            $safety = $this->safetyGate->reserveEarning(
                $policy,
                (int) $lockedOrder->customer_id,
                $points,
                (int) $lockedOrder->id,
            );
            if (! $safety['ok']) {
                return ['ok' => false, 'reason' => $safety['reason']];
            }
            $createdAt = now();

            $grant = new RewardCompletedOrderGrant();
            $grant->uuid = \Illuminate\Support\Str::uuid()->toString();
            $grant->user_id = $lockedOrder->customer_id;
            $grant->order_id = $lockedOrder->id;
            $grant->accepted_quote_snapshot_id = $snapshot->id;
            $grant->policy_version_id = $policy->id;
            $grant->earning_event_key = $eventKey;
            $grant->state = RewardCompletedOrderGrant::STATE_PENDING;
            $grant->points_awarded = $points;
            $grant->points_remaining = $points; // lot starts fully pending
            $grant->points_redeemed = 0;
            $grant->points_expired = 0;
            $grant->points_reversed = 0;
            $grant->eligible_amount_ore = $eligible;
            $grant->matures_at = $createdAt->copy()->addDays($rules['pending_days']);
            $grant->expires_at = $createdAt->copy()->addDays($rules['expiry_days']);
            $grant->created_at = $createdAt;
            $grant->updated_at = $createdAt;
            $grant->policy_snapshot = $policySnapshot;
            $grant->eligibility_snapshot = [
                'order_id' => $lockedOrder->id,
                'customer_id' => $lockedOrder->customer_id,
                'completion_proof_id' => $result['proof_id'] ?? null,
                'accepted_quote_snapshot_id' => $snapshot->id,
                'eligible_amount_ore' => $eligible,
                'points_awarded' => $points,
                'policy_version_id' => $policy->id,
                'safety_contract_checksum' => $safety['contract_checksum'],
                'safety_generation' => $safety['generation'],
                'safety_period_start' => $safety['period_start'],
                'safety_liability_ore' => $safety['liability_ore'],
                'resolved_at' => now()->toIso8601String(),
            ];

            try {
                $grant->save();
            } catch (QueryException $e) {
                // Unique (earning_event_key) race: another worker won.
                if ($this->isUniqueViolation($e)) {
                    $won = RewardCompletedOrderGrant::where('earning_event_key', $eventKey)->first();
                    if ($won instanceof RewardCompletedOrderGrant) {
                        return ['ok' => true, 'reason' => 'already_recorded', 'grant' => $won, 'created' => false];
                    }
                }
                throw $e; // surface non-unique failures (constraint checks, etc.)
            }

            return ['ok' => true, 'grant' => $grant, 'created' => true];
        });
    }

    private function isUniqueViolation(Throwable $e): bool
    {
        $code = $e->getCode();
        if ($code === '23505') {
            return true;
        }
        $msg = $e->getMessage();
        // Fallback for sqlite / driver-agnostic detection.
        return str_contains($msg, 'earning_event_key') && (
            str_contains($msg, 'UNIQUE') || str_contains($msg, 'unique') || str_contains($msg, 'duplicate')
        );
    }
}
