<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Rewards;

use App\Services\Rewards\RewardPolicyLifecycleException;
use App\Services\Rewards\RewardProgramPolicyRulesValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RewardProgramPolicyRulesValidatorTest extends TestCase
{
    private function valid(): array
    {
        return [
            'program_enabled' => false,
            'earning_enabled' => true,
            'redemption_enabled' => true,
            'referrals_enabled' => false,
            'points_per_nok' => 10,
            'points_per_completed_order' => 5,
            'minimum_order_ore' => 0,
            'pending_days' => 7,
            'expiry_days' => 365,
            'expiring_window_days' => 30,
            'points_per_nok_redemption' => 1000,
            'maximum_redemption_percent' => 20,
            'earning_reversal_mode' => 'debt',
            'max_reward_debt_points' => 10000,
            'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 1106000,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo',
                'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => 5000,
                'pilot_cohort_enforced' => true,
                'pilot_participant_limit' => 100,
                'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false,
                'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block',
                    'pending_maturity' => 'block',
                    'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow',
                    'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow',
                    'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 0,
                'referred_customer_points' => 0,
                'qualification_order_count' => 1,
                'minimum_qualifying_order_ore' => 10000,
                'monthly_referrer_reward_cap_points' => 10000,
                'reward_delay_days' => 7,
                'reverse_rewards_on_refund' => true,
            ],
        ];
    }

    public function test_complete_disabled_policy_is_valid(): void
    {
        app(RewardProgramPolicyRulesValidator::class)->validateForActivation($this->valid());
        $this->assertTrue(true);
    }

    #[DataProvider('invalid')]
    public function test_invalid_values_are_rejected(string $name, callable $mutate): void
    {
        $rules = $this->valid();
        $mutate($rules);
        $this->expectException(RewardPolicyLifecycleException::class);
        app(RewardProgramPolicyRulesValidator::class)->validateForActivation($rules);
    }

    public static function invalid(): array
    {
        return [
            'missing key' => ['missing', fn (&$r) => $r['pending_days'] = null],
            'unknown root key' => ['unknown', fn (&$r) => $r['x'] = 1],
            'unknown referral key' => ['refkey', fn (&$r) => $r['referrals']['x'] = 1],
            'numeric string' => ['string', fn (&$r) => $r['points_per_nok'] = '10'],
            'float' => ['float', fn (&$r) => $r['points_per_nok'] = 1.5],
            'negative' => ['negative', fn (&$r) => $r['points_per_nok'] = -1],
            'non-boolean module flag' => ['bool', fn (&$r) => $r['earning_enabled'] = 1],
            'expiry equals pending' => ['equal', fn (&$r) => $r['expiry_days'] = 7],
            'expiry below pending' => ['below', fn (&$r) => $r['expiry_days'] = 6],
            'earning enabled without rate' => ['earning', fn (&$r) => [$r['earning_enabled'] = true, $r['points_per_nok'] = 0, $r['points_per_completed_order'] = 0]],
            'zero redemption rate' => ['rate', fn (&$r) => $r['points_per_nok_redemption'] = 0],
            'redemption percent above 100' => ['percent', fn (&$r) => $r['maximum_redemption_percent'] = 101],
            'zero enabled redemption percent' => ['zero-percent', fn (&$r) => $r['maximum_redemption_percent'] = 0],
            'referrals enabled without reward' => ['referral', fn (&$r) => [$r['referrals_enabled'] = true, $r['referrals']['referrer_points'] = 0, $r['referrals']['referred_customer_points'] = 0]],
            'malformed referrals' => ['malformed', fn (&$r) => $r['referrals'] = 'bad'],
            'expiring window string' => ['expiry-window-type', fn (&$r) => $r['expiring_window_days'] = '30'],
            'expiring window zero' => ['expiry-window-zero', fn (&$r) => $r['expiring_window_days'] = 0],
            'expiring window exceeds expiry' => ['expiry-window-too-large', fn (&$r) => $r['expiring_window_days'] = 366],
            'unknown reversal mode' => ['reversal-mode', fn (&$r) => $r['earning_reversal_mode'] = 'ignore'],
            'debt cap float' => ['debt-cap-type', fn (&$r) => $r['max_reward_debt_points'] = 1.5],
            'debt blocker non-boolean' => ['debt-block-type', fn (&$r) => $r['block_redemption_while_in_debt'] = 1],
            'negative monthly budget' => ['budget-negative', fn (&$r) => $r['program_budget_monthly_ore'] = -1],
            'referral minimum string' => ['referral-minimum-type', fn (&$r) => $r['referrals']['minimum_qualifying_order_ore'] = '10000'],
            'negative referrer cap' => ['referrer-cap-negative', fn (&$r) => $r['referrals']['monthly_referrer_reward_cap_points'] = -1],
            'refund reversal non-boolean' => ['refund-reversal-type', fn (&$r) => $r['referrals']['reverse_rewards_on_refund'] = 1],
            'malformed safety contract' => ['safety-shape', fn (&$r) => $r['safety'] = 'bad'],
            'unknown safety key' => ['safety-unknown', fn (&$r) => $r['safety']['x'] = true],
            'invalid budget timezone' => ['safety-timezone', fn (&$r) => $r['safety']['budget_timezone'] = 'Mars/Olympus'],
            'unsupported budget rounding' => ['safety-rounding', fn (&$r) => $r['safety']['budget_liability_rounding'] = 'floor'],
            'zero user earning cap' => ['safety-user-cap', fn (&$r) => $r['safety']['per_user_monthly_earning_cap_points'] = 0],
            'cohort flag is not boolean' => ['safety-cohort-flag', fn (&$r) => $r['safety']['pilot_cohort_enforced'] = 1],
            'zero participant limit' => ['safety-participant-limit', fn (&$r) => $r['safety']['pilot_participant_limit'] = 0],
            'initial kill state is not boolean' => ['safety-initial-kill', fn (&$r) => $r['safety']['initial_kill_switch_engaged'] = 1],
            'initial kill state must be engaged' => ['safety-initial-kill-disengaged', fn (&$r) => $r['safety']['initial_kill_switch_engaged'] = false],
            'reversal budget release is unsafe' => ['safety-budget-release', fn (&$r) => $r['safety']['reversal_releases_budget'] = true],
            'reversal cap release is unsafe' => ['safety-cap-release', fn (&$r) => $r['safety']['reversal_releases_user_cap'] = true],
            'malformed kill contract' => ['safety-kill-shape', fn (&$r) => $r['safety']['kill_switch'] = 'bad'],
            'unknown kill key' => ['safety-kill-unknown', fn (&$r) => $r['safety']['kill_switch']['x'] = 'allow'],
            'kill allows new earnings' => ['safety-kill-earnings', fn (&$r) => $r['safety']['kill_switch']['new_earnings'] = 'allow'],
            'invalid maturity behavior' => ['safety-kill-maturity', fn (&$r) => $r['safety']['kill_switch']['pending_maturity'] = 'ignore'],
            'kill allows new redemption reservation' => ['safety-kill-redemption', fn (&$r) => $r['safety']['kill_switch']['new_redemption_reservations'] = 'allow'],
            'kill blocks release accounting' => ['safety-kill-release', fn (&$r) => $r['safety']['kill_switch']['reserved_redemption_release'] = 'block'],
            'kill blocks reversal accounting' => ['safety-kill-reversal', fn (&$r) => $r['safety']['kill_switch']['reversal_accounting'] = 'block'],
            'kill blocks expiry accounting' => ['safety-kill-expiry', fn (&$r) => $r['safety']['kill_switch']['expiry_accounting'] = 'block'],
        ];
    }
}
