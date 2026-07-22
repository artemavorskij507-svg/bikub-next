<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Rewards;

use App\Filament\Pages\RewardControlCenter;
use App\Filament\Pages\RewardReconciliationWarnings;
use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RewardReadOnlyDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_rewards_view_is_required_without_any_role_bypass(): void
    {
        foreach (['support', 'admin', 'owner'] as $role) {
            $viewer = $this->user('readonly-'.$role, ['rewards.view'], $role);
            $this->actingAs($viewer)->get('/admin/reward-control-center')->assertOk();
            $this->actingAs($viewer)->get('/admin/reward-reconciliation-warnings')->assertOk();

            $forbidden = $this->user('forbidden-'.$role, [], $role);
            $this->actingAs($forbidden)->get('/admin/reward-control-center')->assertForbidden();
            $this->actingAs($forbidden)->get('/admin/reward-reconciliation-warnings')->assertForbidden();
        }
    }

    public function test_control_center_is_a_read_only_production_disabled_policy_dashboard(): void
    {
        $viewer = $this->user('policy-viewer', ['rewards.view'], 'support');
        $creator = User::factory()->create(['name' => 'Policy Creator']);
        $approver = User::factory()->create(['name' => 'Policy Approver']);
        $activator = User::factory()->create(['name' => 'Policy Activator']);
        $retirer = User::factory()->create(['name' => 'Policy Retirer']);
        RewardProgramPolicyVersion::query()->create([
            'version' => 7,
            'rules' => ['program_enabled' => false, 'points_per_nok' => 10, 'referrals' => ['referrer_points' => 0]],
            'created_by' => $creator->id,
            'creation_reason' => 'Controlled release baseline',
        ])->forceFill([
            'state' => 'retired',
            'submitted_by' => $creator->id,
            'submitted_at' => now()->subDays(4),
            'approved_by' => $approver->id,
            'approved_at' => now()->subDays(3),
            'activated_by' => $activator->id,
            'activated_at' => now()->subDays(2),
            'retired_by' => $retirer->id,
            'retired_at' => now()->subDay(),
            'effective_from' => now()->subDays(2),
        ])->save();

        $before = $this->rewardCounts();
        $component = Livewire::actingAs($viewer)->test(RewardControlCenter::class)
            ->assertSee('Production disabled')
            ->assertSee('legacy_config')
            ->assertSee('Version 7')
            ->assertSee('Immutable rules')
            ->assertSee('Policy Creator')
            ->assertSee('Policy Approver')
            ->assertSee('Policy Activator')
            ->assertSee('Policy Retirer')
            ->assertDontSee('<form', false)
            ->assertDontSee('Create draft')
            ->assertDontSee('Edit draft')
            ->assertDontSee('wire:submit', false)
            ->assertDontSee('wire:click', false);

        foreach (['createDraft', 'editDraft', 'saveDraft', 'submit', 'approve', 'activate', 'retire', 'lifecycleTransition'] as $method) {
            $this->assertFalse(method_exists($component->instance(), $method), $method.' must not exist on the page.');
        }
        $this->assertSame($before, $this->rewardCounts());
    }

    public function test_reconciliation_page_renders_healthy_and_anomaly_states_without_mutation_controls(): void
    {
        $viewer = $this->user('reconciliation-viewer', ['rewards.view'], 'support');
        $before = $this->rewardCounts();
        Livewire::actingAs($viewer)->test(RewardReconciliationWarnings::class)
            ->assertSee('Healthy')
            ->assertSee('0 anomalies')
            ->assertDontSee('<form', false)
            ->assertDontSee('Repair')
            ->assertDontSee('Fix');
        $this->assertSame($before, $this->rewardCounts());

        $customer = User::factory()->create();
        DB::table('reward_loyalty_balances')->insert([
            'uuid' => (string) str()->uuid(), 'user_id' => $customer->id,
            'points_balance' => 9, 'points_pending' => 0, 'points_lifetime_earned' => 0,
            'points_lifetime_spent' => 0, 'points_expired' => 0, 'points_debt' => 0,
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $before = $this->rewardCounts();
        Livewire::actingAs($viewer)->test(RewardReconciliationWarnings::class)
            ->assertSee('Anomalies detected')
            ->assertSee('BALANCE_AVAILABLE_MISMATCH')
            ->assertSee((string) $customer->id)
            ->assertDontSee('wire:click', false);
        $this->assertSame($before, $this->rewardCounts());
    }

    private function user(string $roleName, array $permissions, string $panelRole): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate($roleName, 'web');
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        $user->assignRole(Role::findOrCreate($panelRole, 'web'));
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function rewardCounts(): array
    {
        return collect([
            'reward_program_policy_versions', 'reward_admin_audits', 'reward_loyalty_balances',
            'reward_completed_order_grants', 'reward_point_redemptions',
            'reward_point_redemption_allocations', 'reward_grant_reversals', 'reward_point_ledger',
        ])->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])->all();
    }
}
