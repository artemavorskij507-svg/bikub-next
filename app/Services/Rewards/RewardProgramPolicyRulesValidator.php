<?php

declare(strict_types=1);

namespace App\Services\Rewards;

final class RewardProgramPolicyRulesValidator
{
    private const ROOT_KEYS = [
        'program_enabled',
        'earning_enabled',
        'redemption_enabled',
        'referrals_enabled',
        'points_per_nok',
        'points_per_completed_order',
        'minimum_order_ore',
        'pending_days',
        'expiry_days',
        'expiring_window_days',
        'points_per_nok_redemption',
        'maximum_redemption_percent',
        'earning_reversal_mode',
        'max_reward_debt_points',
        'block_redemption_while_in_debt',
        'program_budget_monthly_ore',
        'referrals',
    ];

    private const REFERRAL_KEYS = [
        'referrer_points',
        'referred_customer_points',
        'qualification_order_count',
        'minimum_qualifying_order_ore',
        'monthly_referrer_reward_cap_points',
        'reward_delay_days',
        'reverse_rewards_on_refund',
    ];

    public function validateForActivation(array $rules): void
    {
        $this->requireExactKeys($rules, self::ROOT_KEYS);

        foreach (['program_enabled', 'earning_enabled', 'redemption_enabled', 'referrals_enabled', 'block_redemption_while_in_debt'] as $key) {
            $this->boolean($rules[$key], $key);
        }

        $this->integer($rules['points_per_nok'], 'points_per_nok', 0, 1_000_000_000);
        $this->integer($rules['points_per_completed_order'], 'points_per_completed_order', 0, 1_000_000_000);
        $this->integer($rules['minimum_order_ore'], 'minimum_order_ore', 0, 1_000_000_000_000);
        $this->integer($rules['pending_days'], 'pending_days', 0, 36_500);
        $this->integer($rules['expiry_days'], 'expiry_days', 1, 36_500);
        $this->integer($rules['expiring_window_days'], 'expiring_window_days', 1, 36_500);
        $this->integer($rules['points_per_nok_redemption'], 'points_per_nok_redemption', 1, 1_000_000_000);
        $this->integer($rules['maximum_redemption_percent'], 'maximum_redemption_percent', 0, 100);
        $this->integer($rules['max_reward_debt_points'], 'max_reward_debt_points', 0, 1_000_000_000);
        $this->integer($rules['program_budget_monthly_ore'], 'program_budget_monthly_ore', 0, 1_000_000_000_000);

        if (! is_string($rules['earning_reversal_mode']) || ! in_array($rules['earning_reversal_mode'], ['block', 'debt'], true)) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_INVALID:earning_reversal_mode');
        }
        if ($rules['expiry_days'] <= $rules['pending_days']) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_EXPIRY_MUST_EXCEED_PENDING');
        }
        if ($rules['expiring_window_days'] > $rules['expiry_days']) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_EXPIRING_WINDOW_EXCEEDS_EXPIRY');
        }
        if ($rules['earning_enabled'] && $rules['points_per_nok'] === 0 && $rules['points_per_completed_order'] === 0) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_EARNING_RATE_REQUIRED');
        }
        if ($rules['redemption_enabled'] && $rules['maximum_redemption_percent'] === 0) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_REDEMPTION_RATE_REQUIRED');
        }
        if ($rules['program_enabled'] && $rules['program_budget_monthly_ore'] === 0) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_PROGRAM_BUDGET_REQUIRED');
        }

        if (! is_array($rules['referrals'])) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_INVALID:referrals');
        }
        $referrals = $rules['referrals'];
        $this->requireExactKeys($referrals, self::REFERRAL_KEYS, 'referrals.');
        $this->integer($referrals['referrer_points'], 'referrals.referrer_points', 0, 1_000_000_000);
        $this->integer($referrals['referred_customer_points'], 'referrals.referred_customer_points', 0, 1_000_000_000);
        $this->integer($referrals['qualification_order_count'], 'referrals.qualification_order_count', 1, 1_000_000);
        $this->integer($referrals['minimum_qualifying_order_ore'], 'referrals.minimum_qualifying_order_ore', 0, 1_000_000_000_000);
        $this->integer($referrals['monthly_referrer_reward_cap_points'], 'referrals.monthly_referrer_reward_cap_points', 0, 1_000_000_000);
        $this->integer($referrals['reward_delay_days'], 'referrals.reward_delay_days', 0, 36_500);
        $this->boolean($referrals['reverse_rewards_on_refund'], 'referrals.reverse_rewards_on_refund');

        if ($rules['referrals_enabled'] && $referrals['referrer_points'] === 0 && $referrals['referred_customer_points'] === 0) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_REFERRAL_REWARD_REQUIRED');
        }
        if ($rules['referrals_enabled'] && $referrals['monthly_referrer_reward_cap_points'] === 0) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_REFERRAL_CAP_REQUIRED');
        }
        if ($rules['program_enabled'] && ! $rules['earning_enabled'] && ! $rules['redemption_enabled'] && ! $rules['referrals_enabled']) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_ENABLED_PROGRAM_MODULE_REQUIRED');
        }
    }

    private function requireExactKeys(array $values, array $keys, string $prefix = ''): void
    {
        foreach ($keys as $key) {
            if (! array_key_exists($key, $values)) {
                throw new RewardPolicyLifecycleException('POLICY_RULE_REQUIRED:'.$prefix.$key);
            }
        }
        foreach ($values as $key => $_) {
            if (! in_array($key, $keys, true)) {
                throw new RewardPolicyLifecycleException('POLICY_RULE_UNSUPPORTED:'.$prefix.$key);
            }
        }
    }

    private function boolean(mixed $value, string $key): void
    {
        if (! is_bool($value)) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_BOOLEAN:'.$key);
        }
    }

    private function integer(mixed $value, string $key, int $minimum, int $maximum): void
    {
        if (! is_int($value) || $value < $minimum || $value > $maximum) {
            throw new RewardPolicyLifecycleException('POLICY_RULE_INVALID:'.$key);
        }
    }
}
