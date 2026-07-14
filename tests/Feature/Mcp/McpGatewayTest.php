<?php

namespace Tests\Feature\Mcp;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class McpGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite is required for the MCP gateway tests.');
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

    private function order(): Order
    {
        $scenario = ServiceScenario::create([
            'scenario_key' => 'delivery.parcel.'.uniqid(),
            'slug' => 'delivery-parcel-'.uniqid(),
            'title' => 'MCP Test',
            'service_type' => 'delivery',
            'status' => 'active',
            'currency' => 'NOK',
        ]);

        return Order::create([
            'order_number' => 'ORD-MCP-'.uniqid(),
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => 'delivery.parcel',
            'customer_name' => 'MCP Guest',
            'customer_email' => 'mcp-guest@example.test',
            'status' => OrderStatus::Submitted,
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ])->refresh();
    }

    /**
     * Deliberately does NOT use actingAs(): Sanctum's default guard checks
     * the web session guard before bearer tokens (vendor/laravel/sanctum/
     * src/Guard.php) and would silently swap in an unlimited-ability
     * TransientToken for any actingAs() user, masking exactly the
     * ability-scoping bug this test class exists to catch. A real bearer
     * token is required so the gateway is exercised the same way an actual
     * MCP client would call it.
     */
    private function adminToken(array $abilities, array $permissions = ['admin.orders.view', 'View:Order', 'ViewAny:Order']): string
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->createToken('test', $abilities)->plainTextToken;
    }

    private function bearer(string $token)
    {
        return $this->withHeader('Authorization', "Bearer {$token}");
    }

    public function test_gateway_returns_404_when_disabled_by_default(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => false]);

        $response = $this->getJson('/api/mcp/manifest');

        $response->assertNotFound();
    }

    public function test_gateway_returns_401_when_enabled_but_unauthenticated(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);

        $response = $this->getJson('/api/mcp/manifest');

        $response->assertUnauthorized();
    }

    public function test_manifest_lists_only_read_only_resources_no_tools(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $token = $this->adminToken(['mcp:read']);

        $response = $this->bearer($token)->getJson('/api/mcp/manifest');

        $response->assertOk();
        $response->assertJsonPath('tools', []);
        $response->assertJsonPath('resources.0.name', 'order');
    }

    public function test_order_resource_denies_token_without_mcp_read_ability(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $order = $this->order();
        $token = $this->adminToken(['some:other:ability']);

        $response = $this->bearer($token)->getJson("/api/mcp/resources/orders/{$order->id}");

        $response->assertForbidden();
    }

    public function test_order_resource_denies_when_order_policy_denies(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $order = $this->order();
        // No View:Order/ViewAny:Order permission granted — OrderPolicy::view() must deny.
        $token = $this->adminToken(['mcp:read'], permissions: []);

        $response = $this->bearer($token)->getJson("/api/mcp/resources/orders/{$order->id}");

        $response->assertForbidden();
    }

    public function test_order_resource_returns_order_truth_without_pii_when_fully_authorized(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $order = $this->order();
        $token = $this->adminToken(['mcp:read']);

        $response = $this->bearer($token)->getJson("/api/mcp/resources/orders/{$order->id}");

        $response->assertOk();
        $response->assertJsonPath('order_number', $order->order_number);
        $response->assertJsonPath('data.operational_status', 'submitted');
        $response->assertJsonMissingPath('data.customer_email');
        $response->assertDontSee($order->customer_email, false);
    }

    public function test_no_mutating_verbs_are_registered_under_the_mcp_prefix(): void
    {
        $mutating = collect(Route::getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/mcp'))
            ->filter(fn ($route) => array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']));

        $this->assertCount(0, $mutating, 'No write-capable routes may exist under /mcp this phase.');
    }
}
