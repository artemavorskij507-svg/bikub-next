<?php

namespace Tests\Feature\Orders;

use App\Filament\Pages\NotificationsControl;
use App\Models\NotificationDeliveryLog;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Notifications\CustomerTransactionalNotification;
use App\Settings\OperationsSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification as NotificationFacade;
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

    public function test_admin_with_permission_can_toggle_email_kill_switch_after_providing_a_reason(): void
    {
        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->set('toggleReason', 'Incident: email provider degraded')
            ->call('toggleEmailEnabled')
            ->assertHasNoErrors();

        $this->assertFalse(app(OperationsSettings::class)->email_notifications_enabled);
    }

    public function test_toggle_is_rejected_without_a_reason(): void
    {
        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->set('toggleReason', '')
            ->call('toggleEmailEnabled');

        $this->assertTrue(app(OperationsSettings::class)->email_notifications_enabled, 'Toggle must not apply without a reason.');
    }

    public function test_repeated_toggle_of_the_same_setting_is_cooled_down(): void
    {
        $component = Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->set('toggleReason', 'First change')
            ->call('toggleEmailEnabled');

        $this->assertFalse(app(OperationsSettings::class)->email_notifications_enabled);

        $component->set('toggleReason', 'Immediate second change')->call('toggleEmailEnabled');

        $this->assertFalse(app(OperationsSettings::class)->email_notifications_enabled, 'A second toggle within the cooldown window must be rejected, leaving the value unchanged from the first toggle.');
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

    public function test_toggling_writes_an_activity_log_entry_with_the_reason(): void
    {
        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->set('toggleReason', 'Testing SMS provider outage response')
            ->call('toggleSmsEnabled');

        $this->assertDatabaseHas('activity_log', [
            'description' => 'Notification channel kill-switch toggled: sms_notifications_enabled',
        ]);
        $log = \Spatie\Activitylog\Models\Activity::where('event', 'notifications_control.toggled')->latest()->first();
        $this->assertSame('Testing SMS provider outage response', $log->properties['reason']);
    }

    public function test_delivery_log_is_populated_when_a_transactional_notification_is_sent(): void
    {
        $user = User::factory()->create(['communication_preferences' => ['email' => true]]);
        $user->notify(new CustomerTransactionalNotification('password_changed', essential: true));

        $log = NotificationDeliveryLog::where('notification_class', CustomerTransactionalNotification::class)->first();
        $this->assertNotNull($log);
        // Mail is not the 'database' channel, so it lands as 'sent' rather
        // than 'delivered' - there is no real delivery-receipt infrastructure
        // to honestly claim more than that.
        $this->assertSame('sent', $log->status);
        $this->assertSame('password_changed', $log->event_key);
        $this->assertSame(User::class, $log->recipient_type);
        $this->assertSame($user->id, $log->recipient_id);
    }

    public function test_delivery_log_shows_in_control_page_with_preview_and_mark_reviewed(): void
    {
        $user = User::factory()->create(['communication_preferences' => ['email' => true]]);
        $user->notify(new CustomerTransactionalNotification('password_changed', essential: true));
        $log = NotificationDeliveryLog::first();

        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->assertSee('password_changed')
            ->call('openPreview', $log->id)
            ->assertSee('Preview — password_changed')
            ->call('closePreview')
            ->call('markLogReviewed', $log->id)
            ->assertHasNoErrors();

        $this->assertNotNull($log->fresh()->reviewed_at);
    }

    public function test_resend_dispatches_a_new_notification_with_cooldown_enforced(): void
    {
        $scenario = ServiceScenario::create(['scenario_key' => 'delivery.parcel.nc-resend', 'slug' => 'delivery-parcel-nc-resend', 'title' => 'NC Resend', 'service_type' => 'delivery', 'status' => 'active', 'currency' => 'NOK']);
        $user = User::factory()->create(['communication_preferences' => ['email' => true]]);
        $order = Order::create(['order_number' => 'ORD-NC-RESEND', 'customer_id' => $user->id, 'service_scenario_id' => $scenario->id, 'service_scenario_key' => 'delivery.parcel', 'status' => 'submitted', 'payment_status' => 'pending', 'currency' => 'NOK']);

        $user->notify(new CustomerTransactionalNotification('order_created', ['order_number' => $order->order_number]));
        $log = NotificationDeliveryLog::where('notification_class', CustomerTransactionalNotification::class)->first();
        // Matches the established cooldown convention (ManualQuoteService::
        // resendQuoteNotification()): the cooldown also covers the original
        // send, not just prior resends, so back-date it here to simulate an
        // original send from well outside the cooldown window.
        $log->forceFill(['created_at' => now()->subMinutes(10)])->save();

        NotificationFacade::fake();

        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->call('resendLog', $log->id)
            ->assertHasNoErrors();

        NotificationFacade::assertSentTo($user, CustomerTransactionalNotification::class);
        $this->assertSame(1, $log->fresh()->resent_count);

        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->call('resendLog', $log->id);

        $this->assertSame(1, $log->fresh()->resent_count, 'A second resend within the cooldown window must be rejected.');
    }

    public function test_resend_is_not_available_for_non_transactional_notification_classes(): void
    {
        $user = User::factory()->create();
        $log = NotificationDeliveryLog::create([
            'notification_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'channel' => 'database',
            'notification_class' => \App\Notifications\Orders\QuoteReady::class,
            'event_key' => 'quote_ready',
            'recipient_type' => User::class,
            'recipient_id' => $user->id,
            'status' => 'delivered',
        ]);

        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->assertSee('quote_ready')
            ->call('resendLog', $log->id);

        $this->assertSame(0, $log->fresh()->resent_count);
    }

    public function test_metrics_expose_notification_queue_depth(): void
    {
        \Illuminate\Support\Facades\DB::table('jobs')->insert([
            'queue' => 'notifications',
            'payload' => json_encode(['displayName' => 'App\\Notifications\\CustomerTransactionalNotification']),
            'attempts' => 0,
            'created_at' => now()->subMinutes(3)->timestamp,
            'available_at' => now()->timestamp,
        ]);

        Livewire::actingAs($this->admin())
            ->test(NotificationsControl::class)
            ->assertSee('Pending on "notifications" queue', false);
    }
}
