<?php

declare(strict_types=1);

namespace App\Services\Rewards;

final class RewardProgramPolicyRulesValidator
{
    private const REQUIRED = [
        'program_enabled', 'points_per_nok', 'points_per_order', 'minimum_order_ore',
        'pending_days', 'expiry_days', 'points_per_nok_redemption', 'maximum_redemption_ore',
        'maximum_redemption_percent', 'referral',
    ];

    public function validateForActivation(array $rules): void
    {
        foreach (self::REQUIRED as $key) {
            if (! array_key_exists($key, $rules)) {
                throw new RewardPolicyLifecycleException("POLICY_RULE_REQUIRED:{$key}");
            }
        }
        $allowed = array_flip(self::REQUIRED);
        foreach ($rules as $key => $_) {
            if (! isset($allowed[$key])) {
                throw new RewardPolicyLifecycleException("POLICY_RULE_UNSUPPORTED:{$key}");
            }
        }
        if (! is_bool($rules['program_enabled'])) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_BOOLEAN:program_enabled');
        }
        $this->integer($rules, 'points_per_nok', 0);
        $this->integer($rules, 'points_per_order', 0);
        $this->integer($rules, 'minimum_order_ore', 0);
        $this->integer($rules, 'pending_days', 0);
        $this->integer($rules, 'expiry_days', 1);
        $this->integer($rules, 'points_per_nok_redemption', 1);
        $this->integer($rules, 'maximum_redemption_ore', 0);
        $this->integer($rules, 'maximum_redemption_percent', 0, 100);
        if (! is_array($rules['referral']) || array_keys($rules['referral']) !== ['enabled'] || ! is_bool($rules['referral']['enabled'])) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_INVALID:referral');
        }
    }

    private function integer(array $rules, string $key, int $minimum, ?int $maximum = null): void
    {
        $value = $rules[$key];
        if (! is_int($value) || $value < $minimum || ($maximum !== null && $value > $maximum)) {
            throw new RewardPolicyLifecycleException("POLICY_RULE_INVALID:{$key}");
        }
    }
}
