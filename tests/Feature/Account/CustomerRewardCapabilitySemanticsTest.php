<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\User;
use App\Services\Rewards\RewardSafetyContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class CustomerRewardCapabilitySemanticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_policy_and_static_config_are_configured_but_unavailable(): void
    {
        config([
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
            'reward_benefits.activation_enabled' => false,
        ]);
        $user = User::factory()->create();
        $this->policy($user, 'draft');

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.state', 'inactive')
            ->assertJsonPath('data.configured.referrals', true)
            ->assertJsonPath('data.configured.loyalty', true)
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', false);
    }

    public function test_active_policy_with_rollout_disabled_is_unavailable(): void
    {
        config([
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
            'reward_benefits.activation_enabled' => false,
        ]);
        $user = User::factory()->create();
        $this->policy($user, 'active');

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.state', 'inactive')
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', false);
    }

    public function test_kill_switch_engaged_is_unavailable(): void
    {
        config([
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
            'reward_benefits.activation_enabled' => true,
        ]);
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active');
        $this->safetyState($policy, $user, true);

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.state', 'inactive')
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', false);
    }

    public function test_safety_checksum_mismatch_is_unavailable(): void
    {
        config([
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
            'reward_benefits.activation_enabled' => true,
        ]);
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active');
        $this->safetyState($policy, $user, false, str_repeat('f', 64));

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.state', 'inactive')
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', false);
    }

    public function test_no_active_policy_is_unavailable(): void
    {
        $this->enableAllStaticConfiguration();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/account/api/rewards')->assertOk();

        $this->assertAllLiveCapabilitiesUnavailable($response);
        $response->assertJsonPath('data.configured.activation', true)
            ->assertJsonPath('data.configured.auto_triggers', true)
            ->assertJsonPath('data.configured.referral_points', true)
            ->assertJsonPath('data.configured.order_points', true)
            ->assertJsonPath('data.configured.coupon_points', true)
            ->assertJsonPath('data.configured.wallet', true)
            ->assertJsonPath('data.configured.referrals', true)
            ->assertJsonPath('data.configured.loyalty', true);
    }

    public function test_active_policy_with_null_effective_date_is_unavailable(): void
    {
        $this->enableAllStaticConfiguration();
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active', [], 'null');
        $this->safetyState($policy, $user, false);

        $this->assertAllLiveCapabilitiesUnavailable(
            $this->actingAs($user)->getJson('/account/api/rewards')->assertOk(),
        );
    }

    public function test_active_policy_with_future_effective_date_is_unavailable(): void
    {
        $this->enableAllStaticConfiguration();
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active', [], 'future');
        $this->safetyState($policy, $user, false);

        $this->assertAllLiveCapabilitiesUnavailable(
            $this->actingAs($user)->getJson('/account/api/rewards')->assertOk(),
        );
    }

    public function test_active_policy_with_missing_safety_state_is_unavailable(): void
    {
        $this->enableAllStaticConfiguration();
        $user = User::factory()->create();
        $this->policy($user, 'active');

        $this->assertAllLiveCapabilitiesUnavailable(
            $this->actingAs($user)->getJson('/account/api/rewards')->assertOk(),
        );
    }

    public function test_program_and_corresponding_policy_features_gate_live_capabilities(): void
    {
        config([
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
            'reward_benefits.activation_enabled' => true,
        ]);
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active', [
            'program_enabled' => false,
            'earning_enabled' => true,
            'redemption_enabled' => true,
            'referrals_enabled' => true,
        ]);
        $this->safetyState($policy, $user, false);

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', false);
    }

    public function test_valid_runtime_exposes_only_policy_permitted_features(): void
    {
        $this->enableAllStaticConfiguration();
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active', [
            'earning_enabled' => false,
            'redemption_enabled' => true,
            'referrals_enabled' => false,
        ]);
        $this->safetyState($policy, $user, false);

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.state', 'read_only')
            ->assertJsonPath('data.capabilities.activation_enabled', true)
            ->assertJsonPath('data.capabilities.auto_triggers_enabled', false)
            ->assertJsonPath('data.capabilities.referral_points_enabled', false)
            ->assertJsonPath('data.capabilities.order_points_enabled', false)
            ->assertJsonPath('data.capabilities.coupon_points_enabled', false)
            ->assertJsonPath('data.capabilities.wallet_enabled', true)
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', true);
    }

    public function test_all_required_gates_open_live_capabilities(): void
    {
        $this->enableAllStaticConfiguration();
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active');
        $this->safetyState($policy, $user, false);

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk()
            ->assertJsonPath('data.state', 'read_only')
            ->assertJsonPath('data.capabilities.activation_enabled', true)
            ->assertJsonPath('data.capabilities.auto_triggers_enabled', true)
            ->assertJsonPath('data.capabilities.referral_points_enabled', true)
            ->assertJsonPath('data.capabilities.order_points_enabled', true)
            ->assertJsonPath('data.capabilities.coupon_points_enabled', true)
            ->assertJsonPath('data.capabilities.wallet_enabled', true)
            ->assertJsonPath('data.capabilities.referrals_enabled', true)
            ->assertJsonPath('data.capabilities.loyalty_enabled', true)
            ->assertJsonPath('data.configured.referrals', true)
            ->assertJsonPath('data.configured.loyalty', true);
    }

    public function test_rewards_get_is_zero_write_for_referral_and_economic_tables(): void
    {
        config([
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
            'reward_benefits.activation_enabled' => true,
        ]);
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active');
        $this->safetyState($policy, $user, false);
        $tables = [
            'reward_referral_codes',
            'reward_completed_order_grants',
            'reward_point_ledger',
            'reward_loyalty_balances',
            'reward_point_redemptions',
        ];
        $before = collect($tables)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();

        $this->actingAs($user)->getJson('/account/api/rewards')->assertOk();

        $after = collect($tables)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])->all();
        $this->assertSame($before, $after);
        $this->assertSame(0, array_sum($after));
    }

    public function test_existing_rewards_api_uses_the_same_fail_closed_live_capability_truth(): void
    {
        config(['reward_benefits.activation_enabled' => false]);
        $user = User::factory()->create();
        $policy = $this->policy($user, 'active');
        $this->safetyState($policy, $user, false);

        $this->actingAs($user)->getJson('/account/api/rewards/api')->assertOk()
            ->assertJsonPath('data.capabilities.policy.program', false)
            ->assertJsonPath('data.capabilities.policy.earning', false)
            ->assertJsonPath('data.capabilities.policy.redemption', false)
            ->assertJsonPath('data.capabilities.policy.referrals', false)
            ->assertJsonPath('data.capabilities.customerRedemption', false)
            ->assertJsonPath('data.summary.availablePoints', 0)
            ->assertJsonCount(0, 'data.earningHistory');
    }

    private function enableAllStaticConfiguration(): void
    {
        config([
            'reward_benefits.activation_enabled' => true,
            'rewards.auto_triggers_enabled' => true,
            'rewards.referral_points_enabled' => true,
            'rewards.order_points_enabled' => true,
            'rewards.coupon_points_enabled' => true,
            'rewards.wallet_enabled' => true,
            'rewards.referrals_enabled' => true,
            'rewards.loyalty_enabled' => true,
        ]);
    }

    private function assertAllLiveCapabilitiesUnavailable(TestResponse $response): void
    {
        $response->assertJsonPath('data.state', 'inactive')
            ->assertJsonPath('data.capabilities.activation_enabled', false)
            ->assertJsonPath('data.capabilities.auto_triggers_enabled', false)
            ->assertJsonPath('data.capabilities.referral_points_enabled', false)
            ->assertJsonPath('data.capabilities.order_points_enabled', false)
            ->assertJsonPath('data.capabilities.coupon_points_enabled', false)
            ->assertJsonPath('data.capabilities.wallet_enabled', false)
            ->assertJsonPath('data.capabilities.referrals_enabled', false)
            ->assertJsonPath('data.capabilities.loyalty_enabled', false);
    }

    private function policy(
        User $user,
        string $state = 'draft',
        array $overrides = [],
        string $effectiveFrom = 'past',
    ): RewardProgramPolicyVersion {
        $policy = RewardProgramPolicyVersion::create([
            'version' => 9001,
            'rules' => array_replace([
                'program_enabled' => true,
                'earning_enabled' => true,
                'redemption_enabled' => false,
                'referrals_enabled' => true,
                'points_per_nok' => 1,
                'points_per_completed_order' => 20,
                'minimum_order_ore' => 10000,
                'pending_days' => 14,
                'expiry_days' => 365,
                'expiring_window_days' => 30,
                'points_per_nok_redemption' => 200,
                'maximum_redemption_percent' => 10,
                'earning_reversal_mode' => 'block',
                'max_reward_debt_points' => 0,
                'block_redemption_while_in_debt' => true,
                'program_budget_monthly_ore' => 415800,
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
                    'referrer_points' => 500,
                    'referred_customer_points' => 145,
                    'qualification_order_count' => 1,
                    'minimum_qualifying_order_ore' => 20000,
                    'monthly_referrer_reward_cap_points' => 5000,
                    'reward_delay_days' => 30,
                    'reverse_rewards_on_refund' => true,
                ],
            ], $overrides),
            'created_by' => $user->id,
            'creation_reason' => 'customer capability semantics test',
        ]);

        if ($state === 'active') {
            $policy->forceFill([
                'state' => 'active',
                'effective_from' => match ($effectiveFrom) {
                    'null' => null,
                    'future' => now()->addHour(),
                    default => now()->subMinute(),
                },
                'activated_by' => $user->id,
                'activated_at' => now(),
                'activation_reason' => 'test only',
            ])->save();
        }

        return $policy;
    }

    private function safetyState(
        RewardProgramPolicyVersion $policy,
        User $user,
        bool $engaged,
        ?string $checksum = null,
    ): RewardProgramSafetyState {
        return RewardProgramSafetyState::create([
            'policy_version_id' => $policy->id,
            'contract_checksum' => $checksum ?? app(RewardSafetyContract::class)->checksum($policy->rules),
            'kill_switch_engaged' => $engaged,
            'generation' => 1,
            'reason_code' => 'customer_capability_test',
            'changed_by' => $user->id,
            'changed_at' => now(),
        ]);
    }
}
