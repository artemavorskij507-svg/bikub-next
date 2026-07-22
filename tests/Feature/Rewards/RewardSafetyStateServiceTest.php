<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\RewardAdminAudit;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\RewardSafetyEvent;
use App\Models\User;
use App\Services\Rewards\RewardSafetyOperationGate;
use App\Services\Rewards\RewardSafetyStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RewardSafetyStateServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_initializes_and_changes_an_audited_kill_switch(): void
    {
        $owner = User::factory()->create();
        Permission::findOrCreate('rewards.approve', 'web');
        Role::findOrCreate('owner', 'web')->givePermissionTo('rewards.approve');
        $owner->assignRole('owner');
        $policy = RewardProgramPolicyVersion::create([
            'version' => 1,
            'rules' => $this->rules(),
            'created_by' => $owner->id,
            'creation_reason' => 'test',
        ]);

        $service = app(RewardSafetyStateService::class);
        $state = $service->initialize($policy, $owner, 'initial_safe_state', 'corr-init');

        $this->assertTrue($state->kill_switch_engaged);
        $this->assertSame(1, $state->generation);
        $this->assertSame(64, strlen($state->contract_checksum));
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'kill_switch_initialized')->count());
        $this->assertSame(1, RewardAdminAudit::where('action', 'reward_safety.kill_switch_initialized')->count());

        $changed = $service->setKillSwitch($policy, $owner, false, 'owner_pilot_window', 'corr-off');
        $this->assertFalse($changed->kill_switch_engaged);
        $this->assertSame(2, $changed->generation);
        $this->assertSame(1, RewardSafetyEvent::where('event_type', 'kill_switch_disengaged')->count());
        $this->assertSame(1, RewardAdminAudit::where('action', 'reward_safety.kill_switch_disengaged')->count());
    }

    public function test_engaged_kill_switch_applies_the_versioned_operation_contract(): void
    {
        $owner = User::factory()->create();
        Permission::findOrCreate('rewards.approve', 'web');
        Role::findOrCreate('owner', 'web')->givePermissionTo('rewards.approve');
        $owner->assignRole('owner');
        $policy = RewardProgramPolicyVersion::create([
            'version' => 1, 'rules' => $this->rules(),
            'created_by' => $owner->id, 'creation_reason' => 'test',
        ]);
        app(RewardSafetyStateService::class)->initialize($policy, $owner, 'initial_safe_state', 'corr-init');
        $gate = app(RewardSafetyOperationGate::class);

        $this->assertSame('kill_switch_engaged', $gate->check($policy, 'new_earnings')['reason']);
        $this->assertSame('kill_switch_engaged', $gate->check($policy, 'pending_maturity')['reason']);
        $this->assertSame('kill_switch_engaged', $gate->check($policy, 'new_redemption_reservations')['reason']);
        foreach (['reserved_redemption_release', 'reserved_redemption_spend', 'reversal_accounting', 'expiry_accounting'] as $operation) {
            $this->assertTrue($gate->check($policy, $operation)['ok'], $operation);
        }

        RewardProgramSafetyState::where('policy_version_id', $policy->id)->update(['contract_checksum' => str_repeat('0', 64)]);
        $this->assertSame('safety_contract_checksum_conflict', $gate->check($policy, 'reversal_accounting')['reason']);
    }

    private function rules(): array
    {
        return [
            'program_enabled' => true, 'earning_enabled' => true,
            'redemption_enabled' => false, 'referrals_enabled' => false,
            'points_per_nok' => 1, 'points_per_completed_order' => 20,
            'minimum_order_ore' => 10000, 'pending_days' => 14,
            'expiry_days' => 365, 'expiring_window_days' => 30,
            'points_per_nok_redemption' => 200, 'maximum_redemption_percent' => 10,
            'earning_reversal_mode' => 'block', 'max_reward_debt_points' => 0,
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
                    'new_earnings' => 'block', 'pending_maturity' => 'block',
                    'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow',
                    'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow', 'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 500, 'referred_customer_points' => 145,
                'qualification_order_count' => 1, 'minimum_qualifying_order_ore' => 20000,
                'monthly_referrer_reward_cap_points' => 5000,
                'reward_delay_days' => 30, 'reverse_rewards_on_refund' => true,
            ],
        ];
    }
}
