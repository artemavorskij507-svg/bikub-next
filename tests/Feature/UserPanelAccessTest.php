<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_registered_admin_order_page_while_normal_customer_is_forbidden(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findOrCreate('super_admin', 'web'));
        $customer = User::factory()->create();

        $this->actingAs($superAdmin)->get('/admin/orders')->assertOk();
        $this->actingAs($customer)->get('/admin/orders')->assertForbidden();
    }

    public function test_missing_admin_order_record_returns_not_found_for_super_admin(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findOrCreate('super_admin', 'web'));

        $this->actingAs($superAdmin)->get('/admin/orders/does-not-exist')->assertNotFound();
    }

    public function test_super_admin_can_access_admin_panel_while_normal_customer_is_denied(): void
    {
        $role = Role::findOrCreate('super_admin', 'web');
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($role);
        $customer = User::factory()->create();
        $panel = Panel::make()->id('admin');

        $this->assertTrue($superAdmin->canAccessPanel($panel));
        $this->assertFalse($customer->canAccessPanel($panel));
    }

    public function test_rewards_approver_can_access_admin_panel_with_only_reward_approval_permissions(): void
    {
        $role = Role::findOrCreate('rewards_approver', 'web');
        $role->syncPermissions([
            Permission::findOrCreate('rewards.view', 'web'),
            Permission::findOrCreate('rewards.approve', 'web'),
        ]);
        $approver = User::factory()->create();
        $approver->assignRole($role);
        $panel = Panel::make()->id('admin');

        $this->assertTrue($approver->canAccessPanel($panel));
        $this->assertTrue($approver->can('rewards.view'));
        $this->assertTrue($approver->can('rewards.approve'));
        $this->assertFalse($approver->can('admin.finance.manage'));
        $this->assertFalse($approver->can('rewards.manage'));
    }
}
