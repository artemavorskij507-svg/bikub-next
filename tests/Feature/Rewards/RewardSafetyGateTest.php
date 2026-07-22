<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\RewardPilotParticipant;
use App\Models\RewardProgramMonthlyBudget;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardSafetyEvent;
use App\Models\RewardUserMonthlyEarningCounter;
use App\Models\User;
use App\Services\Rewards\RewardPilotCohortService;
use App\Services\Rewards\RewardSafetyGateService;
use App\Services\Rewards\RewardSafetyStateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RewardSafetyGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_cohort_limit_and_atomic_budget_and_user_cap_fail_closed(): void
    {
        [$policy, $owner] = $this->policyAndOwner();
        $state = app(RewardSafetyStateService::class)->initialize($policy, $owner, 'safe_default', 'corr-init');
        app(RewardSafetyStateService::class)->setKillSwitch($policy, $owner, false, 'test_window', 'corr-off');
        $this->assertFalse($state->fresh()->kill_switch_engaged);

        $a = User::factory()->create();
        $b = User::factory()->create();
        $c = User::factory()->create();
        $cohort = app(RewardPilotCohortService::class);
        $cohort->approve($policy, $a, $owner, 'owner_approved', 'cohort-a');
        $cohort->approve($policy, $b, $owner, 'owner_approved', 'cohort-b');
        $denied = $cohort->approve($policy, $c, $owner, 'owner_approved', 'cohort-c');

        $this->assertFalse($denied['ok']);
        $this->assertSame('pilot_participant_limit_exceeded', $denied['reason']);
        $this->assertSame(2, RewardPilotParticipant::where('state', 'approved')->count());

        $gate = app(RewardSafetyGateService::class);
        $unknown = $gate->reserveEarning($policy, $c->id, 100, 9000);
        $this->assertSame('pilot_participant_not_approved', $unknown['reason']);

        $first = $gate->reserveEarning($policy, $a->id, 100, 9001);
        $this->assertTrue($first['ok']);
        $this->assertSame(50, $first['liability_ore']);

        $replay = $gate->reserveEarning($policy, $a->id, 100, 9001);
        $this->assertTrue($replay['ok']);
        $this->assertSame('safety_already_reserved', $replay['reason']);
        $this->assertSame(100, RewardProgramMonthlyBudget::value('points_issued'));
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'safety_reserved')->count());

        $conflict = $gate->reserveEarning($policy, $a->id, 101, 9001);
        $this->assertFalse($conflict['ok']);
        $this->assertSame('earning_safety_reservation_conflict', $conflict['reason']);
        $this->assertSame(100, RewardProgramMonthlyBudget::value('points_issued'));

        $userCap = $gate->reserveEarning($policy, $a->id, 100, 9002);
        $this->assertSame('per_user_monthly_earning_cap_exceeded', $userCap['reason']);

        $secondUser = $gate->reserveEarning($policy, $b->id, 100, 9003);
        $this->assertTrue($secondUser['ok']);
        $budget = $gate->reserveEarning($policy, $b->id, 1, 9004);
        $this->assertSame('monthly_budget_exceeded', $budget['reason']);

        $this->assertSame(100, RewardProgramMonthlyBudget::value('liability_ore_used'));
        $this->assertSame(200, RewardProgramMonthlyBudget::value('points_issued'));
        $this->assertSame(100, RewardUserMonthlyEarningCounter::where('user_id', $a->id)->value('points_issued'));
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'pilot_participant_limit_exceeded')->count());
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'per_user_monthly_earning_cap_exceeded')->count());
        $this->assertSame(1, RewardSafetyEvent::where('reason_code', 'monthly_budget_exceeded')->count());
    }

    private function policyAndOwner(): array
    {
        $owner = User::factory()->create();
        Permission::findOrCreate('rewards.approve', 'web');
        Role::findOrCreate('owner', 'web')->givePermissionTo('rewards.approve');
        $owner->assignRole('owner');
        $policy = RewardProgramPolicyVersion::create([
            'version' => 1, 'rules' => $this->rules(),
            'created_by' => $owner->id, 'creation_reason' => 'test',
        ]);

        return [$policy, $owner];
    }

    private function rules(): array
    {
        return [
            'program_enabled' => true, 'earning_enabled' => true,
            'redemption_enabled' => false, 'referrals_enabled' => false,
            'points_per_nok' => 1, 'points_per_completed_order' => 20,
            'minimum_order_ore' => 0, 'pending_days' => 14,
            'expiry_days' => 365, 'expiring_window_days' => 30,
            'points_per_nok_redemption' => 200, 'maximum_redemption_percent' => 10,
            'earning_reversal_mode' => 'block', 'max_reward_debt_points' => 0,
            'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 100,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo', 'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => 150,
                'pilot_cohort_enforced' => true, 'pilot_participant_limit' => 2,
                'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false, 'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block', 'pending_maturity' => 'block',
                    'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow', 'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow', 'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 0, 'referred_customer_points' => 0,
                'qualification_order_count' => 1, 'minimum_qualifying_order_ore' => 0,
                'monthly_referrer_reward_cap_points' => 1,
                'reward_delay_days' => 30, 'reverse_rewards_on_refund' => true,
            ],
        ];
    }
}
