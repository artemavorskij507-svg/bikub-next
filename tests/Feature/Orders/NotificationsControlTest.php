<?php

namespace Tests\Feature\Orders;

use App\Filament\Pages\NotificationsControl;
use App\Models\User;
use App\Settings\OperationsSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationsControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedOperationsSettings();
    }

    private function seedOperationsSettings(): void
    {
        $repository = app(\Spatie\LaravelSettings\SettingsRepositories\SettingsRepository::class);
        $defaults = [
            'dispatch_enabled' => false,
            'gps_tracking_enabled' => false,
            'payment_provider_enabled' => false,
            'customer_tracking_enabled' => false,
            'manual_review_required_default' => false,
        ];
        foreach ($defaults as $name => $value) {
            if (! $repository->checkIfPropertyExists('operations', $name)) {
                $repository->createProperty('operations', $name, $value);
            }
        }
    }

    private function admin(bool $canManage = true): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        $permissions = ['admin.operations.view'];
        if ($canManage) {
            $permissions[] = 'admin.notifications.manage';
        }
        foreach ($permissions as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    public function test_page_renders_kill_switch_states_and_metrics(): void
    {
        $this->actingAs($this->admin())
            ->get(NotificationsControl::getUrl())
            ->assertOk()
            ->assertSee('Global notification channel kill-switches')
            ->assertSee('Enabled', false);
    }

    public function test_admin_with_permission_can_toggle_email_kill_switch(): void
    {
        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->call('toggleEmailEnabled')
            ->assertHasNoErrors();

        $this->assertFalse(app(OperationsSettings::class)->email_notifications_enabled);
    }

    public function test_user_without_manage_permission_cannot_toggle_but_can_view(): void
    {
        Livewire::actingAs($this->admin(canManage: false))
            ->test(NotificationsControl::class)
            ->assertDontSee('wire:click="toggleEmailEnabled"', false)
            ->call('toggleEmailEnabled')
            ->assertStatus(403);

        $this->assertTrue(app(OperationsSettings::class)->email_notifications_enabled);
    }

    public function test_toggling_writes_an_activity_log_entry(): void
    {
        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->call('toggleSmsEnabled');

        $this->assertDatabaseHas('activity_log', [
            'description' => 'Notification channel kill-switch toggled: sms_notifications_enabled',
        ]);
    }
}
