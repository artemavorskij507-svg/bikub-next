<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Pages\OrderOperationsWorkspace;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Stage A (TREK continuation): every admin surface that links to a specific
 * order must point at the Order Operations Workspace, not the old Filament
 * OrderResource view page or the legacy standalone order-tracking page -
 * otherwise the Workspace is just one of several competing "the order page"
 * surfaces instead of the single one.
 */
class OrderNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for these navigation tests.');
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
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        foreach ([
            'admin.orders.view', 'admin.orders.manage', 'admin.dispatch.view',
            'View:Order', 'ViewAny:Order', 'Update:Order', 'Create:Order',
        ] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function order(): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.parcel.'.uniqid(),
            'slug' => 'delivery-parcel-'.uniqid(),
            'title' => 'Nav Test',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);

        return Order::create([
            'order_number' => 'ORD-NAV-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.parcel',
            'customer_name' => 'Nav Guest',
            'customer_email' => 'nav-guest@example.test',
            'status' => OrderStatus::Submitted,
            'payment_status' => PaymentStatus::Pending,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ])->refresh();
    }

    public function test_bare_order_operations_path_redirects_to_orders_list(): void
    {
        $response = $this->actingAs($this->admin())->get('/admin/order-operations');
        $response->assertRedirect(\App\Filament\Resources\Orders\OrderResource::getUrl('index'));
    }

    public function test_legacy_order_tracking_page_redirects_to_workspace_tracking_tab(): void
    {
        $order = $this->order();

        Livewire::actingAs($this->admin())
            ->test(\App\Filament\Pages\OrderTracking::class, ['order' => $order])
            ->assertRedirect(OrderOperationsWorkspace::getUrl(['order' => $order, 'tab' => 'tracking']));
    }

    public function test_workspace_honors_tab_query_parameter_deep_link(): void
    {
        $order = $this->order();

        $response = $this->actingAs($this->admin())
            ->get(OrderOperationsWorkspace::getUrl(['order' => $order, 'tab' => 'tracking']));

        $response->assertOk();
        $response->assertSee('ows-tab on', false);
    }

    public function test_workspace_ignores_invalid_tab_query_parameter(): void
    {
        $order = $this->order();

        $response = $this->actingAs($this->admin())
            ->get(OrderOperationsWorkspace::getUrl(['order' => $order, 'tab' => 'not-a-real-tab']));

        $response->assertOk();
        // Falls back to the real default tab instead of accepting an
        // arbitrary string into the Livewire $tab property.
        $response->assertSee('Order summary', false);
    }

    #[DataProvider('orderLinkingViewProvider')]
    public function test_no_admin_view_still_links_to_the_old_order_resource_view_page(string $relativePath): void
    {
        $source = file_get_contents(resource_path($relativePath));

        $this->assertStringNotContainsString(
            "OrderResource::getUrl('view'",
            $source,
            "{$relativePath} must link to OrderOperationsWorkspace, not the old OrderResource view page."
        );
    }

    public static function orderLinkingViewProvider(): array
    {
        return [
            ['views/filament/pages/dispatch-center.blade.php'],
            ['views/filament/pages/orders-hub.blade.php'],
            ['views/filament/pages/live-operations-map.blade.php'],
            ['views/filament/pages/order-board.blade.php'],
            ['views/filament/pages/support-center.blade.php'],
            ['views/filament/resources/support-tickets/view.blade.php'],
        ];
    }
}
