<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Stage C (TREK continuation): real-time delivery was verified manually with
 * a live WebSocket client against the production Reverb service (broadcast
 * -> nginx wss proxy -> real socket, message content confirmed). This test
 * covers what a manual check can't repeat on every deploy: the private
 * channel authorization in routes/channels.php - unmodified from Stage 1 -
 * must keep denying customers/workers/admins who have no real relationship
 * to the order, and keep allowing the three who do.
 */
class OrderChannelAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * phpunit.xml forces BROADCAST_CONNECTION=null for the rest of the suite
     * (a sensible default so most tests never need a real broadcaster) - but
     * NullBroadcaster::auth() is a total no-op, and routes/channels.php only
     * ever gets require()'d once, against whichever driver was the default
     * AT APPLICATION BOOT. Overriding config('broadcasting.default') inside
     * setUp()/a test method is too late: the app (and channels.php) is
     * already booted by then, so the closures end up registered on a
     * NullBroadcaster instance that Broadcast::auth() never even resolves
     * once the driver is switched - every request silently falls through to
     * the final deny in Broadcaster::verifyUserCanAccessChannel(), which
     * would make every assertion below pass for the wrong reason (found by
     * comparing failures against that exact fallback-deny pattern). The env
     * var must be set before the framework boots, i.e. before
     * createApplication() runs for the first test in this class.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        putenv('BROADCAST_CONNECTION=reverb');
        $_ENV['BROADCAST_CONNECTION'] = 'reverb';
        $_SERVER['BROADCAST_CONNECTION'] = 'reverb';
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for these tests.');
        }
    }

    private function order(?User $customer = null): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.parcel.'.uniqid(),
            'slug' => 'delivery-parcel-'.uniqid(),
            'title' => 'Channel Auth Test',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);

        return Order::create([
            'order_number' => 'ORD-CH-'.uniqid(),
            'customer_id' => $customer?->id,
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.parcel',
            'customer_name' => 'Channel Guest',
            'customer_email' => 'channel-guest@example.test',
            'status' => OrderStatus::Submitted,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ])->refresh();
    }

    private function authRequest(Order $order): array
    {
        return [
            'socket_id' => '123.456',
            'channel_name' => 'private-order.'.$order->id,
        ];
    }

    public function test_owning_customer_can_authorize_the_order_channel(): void
    {
        $customer = User::factory()->create();
        $order = $this->order($customer);

        $this->actingAs($customer)
            ->post('/broadcasting/auth', $this->authRequest($order))
            ->assertOk();
    }

    public function test_unrelated_customer_cannot_authorize_the_order_channel(): void
    {
        $order = $this->order(User::factory()->create());
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post('/broadcasting/auth', $this->authRequest($order))
            ->assertForbidden();
    }

    public function test_assigned_worker_can_authorize_the_order_channel(): void
    {
        $order = $this->order();
        $worker = User::factory()->create();
        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);

        $this->actingAs($worker)
            ->post('/broadcasting/auth', $this->authRequest($order))
            ->assertOk();
    }

    public function test_unrelated_worker_cannot_authorize_the_order_channel(): void
    {
        $order = $this->order();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->post('/broadcasting/auth', $this->authRequest($order))
            ->assertForbidden();
    }

    public function test_admin_with_order_policy_view_can_authorize_the_order_channel(): void
    {
        $order = $this->order();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        $role->givePermissionTo(Permission::findOrCreate('View:Order', 'web'));
        $admin->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)
            ->post('/broadcasting/auth', $this->authRequest($order))
            ->assertOk();
    }

    public function test_admin_without_order_policy_permission_cannot_authorize_the_order_channel(): void
    {
        $order = $this->order();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        // No View:Order permission granted.
        $admin->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)
            ->post('/broadcasting/auth', $this->authRequest($order))
            ->assertForbidden();
    }

    public function test_guest_cannot_authorize_the_order_channel(): void
    {
        $order = $this->order();

        // Confirmed against the real production endpoint directly (curl,
        // no session cookie at all): a genuine guest gets 403, not 401 -
        // there is no 'auth' middleware on this route, only the channel
        // closure's own null-user handling, which denies via the same
        // AccessDeniedHttpException (403) as any other rejected user.
        $this->post('/broadcasting/auth', $this->authRequest($order))
            ->assertForbidden();
    }
}
