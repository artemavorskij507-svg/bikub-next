<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;

/** Read-only resolver separating installed modules from effective customer availability. */
final class CustomerRewardCapabilityResolver
{
    public function __construct(
        private readonly RewardSafetyContract $safetyContract,
    ) {}

    public function resolve(): array
    {
        $configured = [
            'activation' => (bool) config('reward_benefits.activation_enabled', false),
            'auto_triggers' => (bool) config('rewards.auto_triggers_enabled', false),
            'referral_points' => (bool) config('rewards.referral_points_enabled', false),
            'order_points' => (bool) config('rewards.order_points_enabled', false),
            'coupon_points' => (bool) config('rewards.coupon_points_enabled', false),
            'wallet' => (bool) config('rewards.wallet_enabled', false),
            'referrals' => (bool) config('rewards.referrals_enabled', false),
            'loyalty' => (bool) config('rewards.loyalty_enabled', false),
        ];
        $policy = RewardProgramPolicyVersion::query()
            ->where('state', 'active')
            ->whereNotNull('effective_from')
            ->where('effective_from', '<=', now())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
        $rules = is_array($policy?->rules) ? $policy->rules : [];
        $safety = $policy === null ? null : RewardProgramSafetyState::query()
            ->where('policy_version_id', $policy->id)
            ->orderByDesc('generation')
            ->orderByDesc('id')
            ->first();
        $expectedChecksum = null;
        if ($policy !== null) {
            try {
                $expectedChecksum = $this->safetyContract->checksum($rules);
            } catch (RewardPolicyLifecycleException) {
                // Invalid active policy provenance is unavailable, never customer-live.
            }
        }
        $safetyContractValid = is_string($expectedChecksum)
            && is_string($safety?->contract_checksum)
            && hash_equals($expectedChecksum, $safety->contract_checksum);
        $programAvailable = $policy !== null
            && $safety !== null
            && $safetyContractValid
            && ! $safety->kill_switch_engaged
            && $configured['activation']
            && ($rules['program_enabled'] ?? false) === true;
        $earningAvailable = $programAvailable && ($rules['earning_enabled'] ?? false) === true;
        $redemptionAvailable = $programAvailable && ($rules['redemption_enabled'] ?? false) === true;
        $referralsAvailable = $programAvailable && ($rules['referrals_enabled'] ?? false) === true;
        $loyaltyAvailable = $earningAvailable || $redemptionAvailable;

        return [
            'configured' => $configured,
            'capabilities' => [
                'activation_enabled' => $programAvailable,
                'auto_triggers_enabled' => $earningAvailable && $configured['auto_triggers'],
                'referral_points_enabled' => $referralsAvailable && $configured['referral_points'],
                'order_points_enabled' => $earningAvailable && $configured['order_points'],
                'coupon_points_enabled' => $earningAvailable && $configured['coupon_points'],
                'wallet_enabled' => $loyaltyAvailable && $configured['wallet'],
                'referrals_enabled' => $referralsAvailable && $configured['referrals'],
                'loyalty_enabled' => $loyaltyAvailable && $configured['loyalty'],
            ],
            'policy_rules' => $rules,
        ];
    }
}
