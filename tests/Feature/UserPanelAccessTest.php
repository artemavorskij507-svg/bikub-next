<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserPanelAccessTest extends TestCase
{
    use RefreshDatabase;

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
}
