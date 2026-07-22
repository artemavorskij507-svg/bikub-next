<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use Illuminate\Support\Facades\DB;
use Throwable;

final class RewardSafetyOperationGate
{
    public function __construct(private readonly RewardSafetyContract $contracts)
    {
    }

    /** @return array{ok:bool,reason:string,generation?:int} */
    public function check(RewardProgramPolicyVersion $policy, string $operation, ?int $userId = null, ?int $grantId = null, ?array $frozenRules = null): array
    {
        try {
            $rules = $frozenRules !== null
                ? (is_array($frozenRules['rules'] ?? null) ? $frozenRules['rules'] : $frozenRules)
                : ($policy->rules ?? []);
            $safety = $this->contracts->safety($rules);
            $checksum = $this->contracts->checksum($rules);
        } catch (Throwable) {
            return ['ok' => false, 'reason' => 'safety_contract_invalid'];
        }
        if (! array_key_exists($operation, $safety['kill_switch'])) {
            return ['ok' => false, 'reason' => 'safety_operation_unsupported'];
        }

        return DB::transaction(function () use ($policy, $operation, $userId, $grantId, $safety, $checksum): array {
            $state = RewardProgramSafetyState::where('policy_version_id', $policy->id)->lockForUpdate()->first();
            if (! $state) {
                return $this->deny($policy->id, $operation, 'safety_state_missing', $userId, $grantId);
            }
            if (! is_string($state->contract_checksum) || ! hash_equals($state->contract_checksum, $checksum)) {
                return $this->deny($policy->id, $operation, 'safety_contract_checksum_conflict', $userId, $grantId);
            }
            if ($state->kill_switch_engaged && $safety['kill_switch'][$operation] === 'block') {
                return $this->deny($policy->id, $operation, 'kill_switch_engaged', $userId, $grantId, (int) $state->generation);
            }

            return ['ok' => true, 'reason' => $state->kill_switch_engaged ? 'kill_switch_operation_allowed' : 'kill_switch_disengaged', 'generation' => (int) $state->generation];
        }, 3);
    }

    private function deny(int $policyId, string $operation, string $reason, ?int $userId, ?int $grantId, ?int $generation = null): array
    {
        RewardSafetyEvent::create([
            'policy_version_id' => $policyId,
            'user_id' => $userId,
            'grant_id' => $grantId,
            'event_type' => 'safety_gate_denied',
            'operation' => $operation,
            'reason_code' => $reason,
            'points' => 0,
            'liability_ore' => 0,
            'context' => ['generation' => $generation],
            'created_at' => now(),
        ]);

        return ['ok' => false, 'reason' => $reason];
    }
}
