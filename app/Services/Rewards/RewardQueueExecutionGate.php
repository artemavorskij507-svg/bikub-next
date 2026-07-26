<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardProgramPolicyVersion;

/**
 * Fail-closed execution-time gate for queued grant lifecycle transitions.
 *
 * This intentionally runs in the worker, not when a job is dispatched. A
 * payload waiting in the queue must observe policy and kill-switch changes.
 */
class RewardQueueExecutionGate
{
    public function __construct(private readonly RewardSafetyOperationGate $safety)
    {
    }

    public function allows(int $grantId, string $operation): bool
    {
        if ($operation === 'pending_maturity'
            && (! config('reward_benefits.activation_enabled', false)
                || ! config('rewards.auto_triggers_enabled', false)
                || ! config('rewards.order_points_enabled', false))) {
            return false;
        }

        $grant = RewardCompletedOrderGrant::query()->find($grantId);
        if (! $grant || ! in_array($operation, ['pending_maturity', 'expiry_accounting'], true)) {
            return false;
        }

        $policy = RewardProgramPolicyVersion::query()->find($grant->policy_version_id);
        if (! $policy || $policy->state !== 'active') {
            return false;
        }
        if ($policy->effective_from === null || $policy->effective_from->isFuture()) {
            return false;
        }

        $rules = $policy->rules;
        if (! is_array($rules) || ($rules['program_enabled'] ?? null) !== true) {
            return false;
        }
        if ($operation === 'pending_maturity' && ($rules['earning_enabled'] ?? null) !== true) {
            return false;
        }
        if (! is_array($grant->policy_snapshot)) {
            return false;
        }

        $decision = $this->safety->check(
            $policy,
            $operation,
            (int) $grant->user_id,
            (int) $grant->id,
            $grant->policy_snapshot,
        );

        return $decision['ok'] === true;
    }
}
