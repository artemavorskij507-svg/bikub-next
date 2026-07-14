<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Pages\OrderOperationsWorkspace;
use App\Models\DispatchAssignment;
use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\OrderPriceQuote;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderOperationsWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for the workspace render tests.');
        }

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

    private function admin(): User
    {
        // Two independent permission namespaces exist in this app and BOTH
        // gate this page: (1) User::canAccessPanel() whitelists specific role
        // NAMES ('owner','admin','dispatcher', ... — see BiKuBeAdminRoleSeeder;
        // 'super_admin' is not one of them, so a user with only that role
        // never even reaches the panel), and (2) OrderPolicy/AdminOsModulePage
        // check Shield-style permission STRINGS ('View:Order', 'admin.orders.view').
        // filament-shield.super_admin.define_via_gate is false, so there is no
        // automatic Gate::before bypass either — mirror what a real admin has:
        // a whitelisted role name plus both permission namespaces explicitly.
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        foreach ([
            'admin.orders.view', 'admin.orders.manage',
            'View:Order', 'ViewAny:Order', 'Update:Order', 'Create:Order',
        ] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function scenario(string $key = 'delivery.parcel'): ServiceScenario
    {
        $suffix = uniqid();

        return ServiceScenario::create([
            'scenario_key' => $key.'.'.$suffix,
            'slug' => str_replace('.', '-', $key).'-'.$suffix,
            'title' => 'Workspace Test '.$key,
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);
    }

    private function order(OrderStatus $status, string $key = 'delivery.parcel', PaymentStatus $pay = PaymentStatus::Pending, array $extra = []): Order
    {
        $scenario = $this->scenario($key);

        return Order::create(array_merge([
            'order_number' => 'ORD-'.$status->value.'-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $key,
            'customer_name' => 'Workspace Guest',
            'customer_email' => 'guest@example.test',
            'status' => $status,
            'payment_status' => $pay,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ], $extra))->refresh();
    }

    private function url(Order $order): string
    {
        return OrderOperationsWorkspace::getUrl(['order' => $order]);
    }

    public function test_workspace_renders_structured_data_for_submitted_order_without_raw_json(): void
    {
        $order = $this->order(OrderStatus::Submitted);

        $response = $this->actingAs($this->admin())->get($this->url($order));

        $response->assertOk();
        $response->assertSee($order->order_number);
        $response->assertSee('Lifecycle truth', false);
        $response->assertSee('Order Operations', false);
        $response->assertSee('ows-bar', false);
        // No raw JSON dump of the intake payload leaks into the page.
        $response->assertDontSee('JSON_PRETTY_PRINT', false);
        $response->assertDontSee('"breakdown":', false);
    }

    public function test_workspace_renders_accepted_order_with_assigned_worker(): void
    {
        $order = $this->order(OrderStatus::Accepted, 'delivery.groceries', PaymentStatus::Reserved);
        $worker = User::factory()->create(['name' => 'Kari Nordmann']);

        DispatchAssignment::create([
            'order_id' => $order->id,
            'assigned_user_id' => $worker->id,
            'assigned_by_user_id' => $worker->id,
            'status' => 'accepted',
            'assignment_type' => 'manual',
            'assigned_at' => now(),
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($order->refresh()));

        $response->assertOk();
        $response->assertSee('Kari Nordmann');
        $response->assertSee('Worker / Dispatch', false);
    }

    public function test_workspace_renders_completed_order_with_completion_proof(): void
    {
        $order = $this->order(OrderStatus::Completed, 'delivery.groceries', PaymentStatus::Paid);
        $worker = User::factory()->create(['name' => 'Ola Worker']);

        OrderCompletionProof::create([
            'order_id' => $order->id,
            'worker_id' => $worker->id,
            'status' => 'accepted',
            'proof_type' => 'text',
            'worker_note' => 'Delivered to door.',
            'submitted_at' => now(),
            'accepted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($order->refresh()));

        $response->assertOk();
        $response->assertSee($order->order_number);
        $response->assertSee('Completed', false);
    }

    public function test_prepare_quote_action_visible_only_for_manual_quote_order(): void
    {
        // Manual-quote order awaiting preparation → button present.
        $manual = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery', 'item_description' => 'Sofa']],
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($manual));
        $response->assertOk();
        $response->assertSee('Prepare manual quote');

        // Standard non-manual order → no prepare button (OrderTruth/service disallows).
        $standard = $this->order(OrderStatus::Submitted, 'delivery.groceries');
        $response2 = $this->actingAs($this->admin())->get($this->url($standard));
        $response2->assertOk();
        $response2->assertDontSee('Prepare manual quote');
    }

    public function test_prepare_quote_action_hidden_after_quote_accepted(): void
    {
        $order = $this->order(OrderStatus::Submitted, 'delivery.bulky', PaymentStatus::Pending, [
            'source' => 'public_manual_quote',
            'metadata' => ['intake' => ['quote_type' => 'bulky_delivery']],
        ]);

        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-'.uniqid(),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100,
            'fees_total' => 0,
            'discounts_total' => 0,
            'tax_total' => 0,
            'total' => 100,
        ]);

        $response = $this->actingAs($this->admin())->get($this->url($order->refresh()));
        $response->assertOk();
        // assertCanPrepare() throws for accepted quotes, so no button.
        $response->assertDontSee('Prepare manual quote');
    }

    public function test_order_resource_no_longer_renders_raw_json_fields(): void
    {
        $source = file_get_contents(app_path('Filament/Resources/Orders/OrderResource.php'));

        $this->assertStringNotContainsString('JSON_PRETTY_PRINT', $source, 'Raw JSON_PRETTY_PRINT rendering must be removed from OrderResource.');
        $this->assertStringNotContainsString("Textarea::make('metadata.intake')", $source);
        $this->assertStringNotContainsString("Textarea::make('lifecycle_events')", $source);
        $this->assertStringNotContainsString("Textarea::make('dispatch_events')", $source);
        // The replacement links to the new workspace.
        $this->assertStringContainsString('OrderOperationsWorkspace', $source);
    }
}
