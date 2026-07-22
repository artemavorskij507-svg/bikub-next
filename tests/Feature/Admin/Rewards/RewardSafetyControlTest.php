<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Rewards;

use App\Filament\Pages\RewardSafetyControl;
use App\Models\{RewardAdminAudit, RewardPilotParticipant, RewardProgramMonthlyBudget, RewardProgramPolicyVersion, RewardProgramSafetyState, RewardSafetyEvent, RewardUserMonthlyEarningCounter, User};
use App\Services\Rewards\{RewardSafetyContract, RewardSafetyControlReadModel};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Schema};
use Livewire\Livewire;
use Spatie\Permission\Models\{Permission, Role};
use Tests\TestCase;

final class RewardSafetyControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_is_gated_only_by_rewards_view_without_role_bypass(): void
    {
        foreach (['support', 'admin', 'owner'] as $roleName) {
            $this->actingAs($this->viewer($roleName, true))->get('/admin/reward-safety-control')->assertOk();
            $this->actingAs($this->viewer($roleName, false))->get('/admin/reward-safety-control')->assertForbidden();
        }
    }

    public function test_missing_active_policy_renders_a_healthy_fail_closed_empty_state_without_mutation(): void
    {
        $before = $this->counts();
        Livewire::actingAs($this->viewer('support', true))->test(RewardSafetyControl::class)
            ->assertSee('Fail closed')->assertSee('No active database policy')->assertSee('Healthy empty state')
            ->assertDontSee('<form', false)->assertDontSee('wire:click', false)->assertDontSee('wire:submit', false);
        $this->assertSame($before, $this->counts());
    }

    public function test_read_model_fails_closed_when_safety_tables_are_unavailable(): void
    {
        Schema::shouldReceive('hasTable')->andReturnFalse();
        $snapshot = app(RewardSafetyControlReadModel::class)->snapshot();
        $this->assertSame('unavailable', $snapshot['status']);
        $this->assertTrue($snapshot['fail_closed']);
        $this->assertSame([], $snapshot['events']);
        $this->assertSame([], $snapshot['audits']);
        $this->assertSame([], $snapshot['cohort']['participants']);
    }

    public function test_healthy_active_policy_renders_all_safety_evidence_read_only(): void
    {
        $viewer = $this->viewer('support', true);
        $owner = User::factory()->create(['name' => 'Safety Owner']);
        $participant = User::factory()->create(['name' => 'Pilot Participant', 'email' => 'pilot@example.test']);
        $policy = $this->activePolicy($owner);
        RewardProgramSafetyState::create([
            'policy_version_id' => $policy->id, 'contract_checksum' => app(RewardSafetyContract::class)->checksum($policy->rules),
            'kill_switch_engaged' => true, 'generation' => 4, 'reason_code' => 'owner_safety_hold',
            'changed_by' => $owner->id, 'changed_at' => now()->subMinute(),
        ]);
        $period = now('Europe/Oslo')->startOfMonth()->toDateString();
        RewardProgramMonthlyBudget::create([
            'policy_version_id' => $policy->id, 'period_start' => $period, 'budget_limit_ore' => 415800,
            'liability_ore_used' => 15800, 'points_issued' => 300, 'grants_issued' => 2,
        ]);
        RewardUserMonthlyEarningCounter::create([
            'policy_version_id' => $policy->id, 'user_id' => $participant->id, 'period_start' => $period,
            'points_limit' => 5000, 'points_issued' => 1200, 'liability_ore_used' => 600, 'grants_issued' => 2,
        ]);
        RewardPilotParticipant::create([
            'policy_version_id' => $policy->id, 'user_id' => $participant->id, 'state' => 'approved',
            'approved_by' => $owner->id, 'approved_at' => now()->subHour(),
        ]);
        RewardSafetyEvent::create([
            'policy_version_id' => $policy->id, 'user_id' => $participant->id, 'actor_id' => $owner->id,
            'event_type' => 'safety_gate_denied', 'operation' => 'new_earnings', 'reason_code' => 'kill_switch_engaged',
            'points' => 25, 'liability_ore' => 13, 'context' => ['order_reference' => 77], 'created_at' => now(),
        ]);
        RewardAdminAudit::create([
            'actor_id' => $owner->id, 'action' => 'reward_safety.kill_switch_engaged',
            'entity_type' => RewardProgramSafetyState::class, 'entity_id' => '1',
            'before_state' => ['kill_switch_engaged' => false], 'after_state' => ['kill_switch_engaged' => true, 'generation' => 4],
            'reason_code' => 'owner_safety_hold', 'internal_note' => 'Owner decision',
            'correlation_id' => 'safety-decision-4', 'idempotency_key' => 'safety-control-test-4',
        ]);

        $before = $this->counts();
        $component = Livewire::actingAs($viewer)->test(RewardSafetyControl::class)
            ->assertSee('Database policy · version 11')->assertSee('Valid · checksum matches')
            ->assertSee('ENGAGED')->assertSee('Generation 4')->assertSee('owner_safety_hold')->assertSee('Safety Owner')
            ->assertSee('NOK 4,158.00')->assertSee('NOK 158.00')->assertSee('NOK 4,000.00')
            ->assertSee('1 / 100')->assertSee('Pilot Participant')->assertSee('pilot@example.test')
            ->assertSee('safety_gate_denied')->assertSee('kill_switch_engaged')
            ->assertSee('reward_safety.kill_switch_engaged')->assertSee('safety-decision-4')
            ->assertDontSee('<form', false)->assertDontSee('wire:click', false)->assertDontSee('wire:submit', false)
            ->assertDontSee('Approve participant')->assertDontSee('Toggle kill switch')->assertDontSee('Repair');
        foreach (['create', 'edit', 'approve', 'revoke', 'toggle', 'repair', 'save', 'submit'] as $method) {
            $this->assertFalse(method_exists($component->instance(), $method), $method.' must not exist on the page.');
        }
        $this->assertSame($before, $this->counts());
    }

    public function test_checksum_and_counter_contract_conflicts_render_as_anomalies(): void
    {
        $viewer = $this->viewer('support', true);
        $owner = User::factory()->create(['name' => 'Safety Owner']);
        $participant = User::factory()->create(['name' => 'Cap Conflict User']);
        $policy = $this->activePolicy($owner);
        RewardProgramSafetyState::create([
            'policy_version_id' => $policy->id, 'contract_checksum' => str_repeat('0', 64),
            'kill_switch_engaged' => false, 'generation' => 2, 'reason_code' => 'pilot_window',
            'changed_by' => $owner->id, 'changed_at' => now(),
        ]);
        $period = now('Europe/Oslo')->startOfMonth()->toDateString();
        RewardProgramMonthlyBudget::create([
            'policy_version_id' => $policy->id, 'period_start' => $period, 'budget_limit_ore' => 999,
            'liability_ore_used' => 900, 'points_issued' => 100, 'grants_issued' => 1,
        ]);
        RewardUserMonthlyEarningCounter::create([
            'policy_version_id' => $policy->id, 'user_id' => $participant->id, 'period_start' => $period,
            'points_limit' => 1000, 'points_issued' => 101, 'liability_ore_used' => 50, 'grants_issued' => 1,
        ]);

        $before = $this->counts();
        Livewire::actingAs($viewer)->test(RewardSafetyControl::class)
            ->assertSee('Safety anomalies detected')->assertSee('Contract checksum conflict')
            ->assertSee('Monthly budget contract conflict')
            ->assertSee('Per-user cap contract conflict')
            ->assertDontSee('wire:click', false);
        $this->assertSame($before, $this->counts());
    }

    private function viewer(string $roleName, bool $allowed): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate($roleName, 'web');
        $user->assignRole($role);
        if ($allowed) $user->givePermissionTo(Permission::findOrCreate('rewards.view', 'web'));
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        return $user;
    }

    private function activePolicy(User $owner): RewardProgramPolicyVersion
    {
        $policy = RewardProgramPolicyVersion::create(['version' => 11, 'rules' => $this->rules(), 'created_by' => $owner->id, 'creation_reason' => 'Safety control test']);
        $policy->forceFill([
            'state' => 'active', 'approved_by' => $owner->id, 'approved_at' => now()->subDay(),
            'activated_by' => $owner->id, 'activated_at' => now()->subHour(), 'effective_from' => now()->subHour(),
        ])->save();
        return $policy->refresh();
    }

    private function rules(): array
    {
        return [
            'program_enabled' => true, 'earning_enabled' => true, 'redemption_enabled' => false, 'referrals_enabled' => false,
            'points_per_nok' => 1, 'points_per_completed_order' => 20, 'minimum_order_ore' => 10000,
            'pending_days' => 14, 'expiry_days' => 365, 'expiring_window_days' => 30,
            'points_per_nok_redemption' => 200, 'maximum_redemption_percent' => 10,
            'earning_reversal_mode' => 'block', 'max_reward_debt_points' => 0, 'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 415800,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo', 'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => 5000, 'pilot_cohort_enforced' => true,
                'pilot_participant_limit' => 100, 'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false, 'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block', 'pending_maturity' => 'block', 'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow', 'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow', 'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 0, 'referred_customer_points' => 0, 'qualification_order_count' => 1,
                'minimum_qualifying_order_ore' => 0, 'monthly_referrer_reward_cap_points' => 1,
                'reward_delay_days' => 30, 'reverse_rewards_on_refund' => true,
            ],
        ];
    }

    private function counts(): array
    {
        return collect([
            'reward_program_policy_versions', 'reward_program_safety_states', 'reward_program_monthly_budgets',
            'reward_user_monthly_earning_counters', 'reward_pilot_participants', 'reward_safety_events', 'reward_admin_audits',
        ])->mapWithKeys(fn (string $table): array => [$table => Schema::hasTable($table) ? DB::table($table)->count() : 0])->all();
    }
}
