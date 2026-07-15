<?php

namespace Tests\Feature\Mcp;

use App\Filament\Pages\McpControlCenter;
use App\Models\McpCallLog;
use App\Models\User;
use App\Settings\OperationsSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class McpControlCenterTest extends TestCase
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
        $permissions = ['admin.system.view'];
        if ($canManage) {
            $permissions[] = 'admin.mcp.manage';
        }
        foreach ($permissions as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    public function test_page_renders_manifest_tokens_and_metrics(): void
    {
        $this->actingAs($this->admin())
            ->get(McpControlCenter::getUrl())
            ->assertOk()
            ->assertSee('MCP read-only gateway')
            ->assertSee('bikube-mcp-read-only-v1')
            ->assertSee('No mcp:read tokens have been issued.');
    }

    public function test_manifest_data_matches_the_real_gateway_controller(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $token = $this->admin()->createToken('t', ['mcp:read'])->plainTextToken;

        $manifestResponse = $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/mcp/manifest');

        Livewire::actingAs($this->admin())
            ->test(McpControlCenter::class)
            ->assertSee($manifestResponse->json('protocol'))
            ->assertSee($manifestResponse->json('resources.0.name'));
    }

    public function test_admin_can_toggle_runtime_kill_switch(): void
    {
        Livewire::actingAs($this->admin())
            ->test(McpControlCenter::class)
            ->call('toggleGatewayEnabled')
            ->assertHasNoErrors();

        $this->assertFalse(app(OperationsSettings::class)->mcp_gateway_enabled);
        $this->assertDatabaseHas('activity_log', ['event' => 'mcp_control_center.gateway_toggled']);
    }

    public function test_runtime_switch_can_only_restrict_never_override_the_env_config(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => false]);

        // Runtime switch stays enabled (the default), but the env config
        // being false must still 404 the real gateway.
        $response = $this->getJson('/api/mcp/manifest');
        $response->assertNotFound();
    }

    public function test_user_without_manage_permission_cannot_toggle_or_revoke(): void
    {
        // A plain user (not run through admin(), which would attach
        // admin.mcp.manage to the shared 'admin' Spatie role and pollute the
        // limited user created below, since both are assigned that same
        // role by name) - token issuance itself needs no Spatie permission.
        $tokenOwner = User::factory()->create();
        $token = $tokenOwner->createToken('t', ['mcp:read']);

        Livewire::actingAs($this->admin(canManage: false))
            ->test(McpControlCenter::class)
            ->assertDontSee('wire:click="toggleGatewayEnabled"', false)
            ->call('toggleGatewayEnabled')
            ->assertStatus(403);

        Livewire::actingAs($this->admin(canManage: false))
            ->test(McpControlCenter::class)
            ->call('revokeToken', $token->accessToken->id)
            ->assertStatus(403);

        $this->assertTrue(app(OperationsSettings::class)->mcp_gateway_enabled);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->accessToken->id]);
    }

    public function test_admin_can_revoke_an_mcp_read_token(): void
    {
        $tokenOwner = $this->admin();
        $token = $tokenOwner->createToken('t', ['mcp:read']);

        Livewire::actingAs($this->admin())
            ->test(McpControlCenter::class)
            ->assertSee('t')
            ->call('revokeToken', $token->accessToken->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseHas('activity_log', ['event' => 'mcp_control_center.token_revoked']);
    }

    public function test_cannot_revoke_a_token_without_the_mcp_read_ability(): void
    {
        $tokenOwner = $this->admin();
        $token = $tokenOwner->createToken('t', ['some:other:ability']);

        Livewire::actingAs($this->admin())
            ->test(McpControlCenter::class)
            ->call('revokeToken', $token->accessToken->id)
            ->assertStatus(404);

        $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->accessToken->id]);
    }

    public function test_real_gateway_calls_are_recorded_in_the_call_log_and_shown_on_the_page(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $tokenOwner = $this->admin();
        $token = $tokenOwner->createToken('audit-test', ['mcp:read'])->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/mcp/manifest')->assertOk();

        $this->assertSame(1, McpCallLog::count());
        $log = McpCallLog::first();
        $this->assertSame(200, $log->status_code);
        $this->assertSame('audit-test', $log->token_name);

        Livewire::actingAs($this->admin())
            ->test(McpControlCenter::class)
            ->assertSee('audit-test');
    }

    public function test_denied_calls_are_also_logged(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);
        $tokenOwner = $this->admin();
        $token = $tokenOwner->createToken('no-ability-test', ['some:other:ability'])->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/mcp/manifest')->assertForbidden();

        $log = McpCallLog::first();
        $this->assertNotNull($log);
        $this->assertSame(403, $log->status_code);
    }

    public function test_missing_bearer_token_is_not_logged_since_no_caller_identity_exists(): void
    {
        config(['bikube-next.mcp_gateway_enabled' => true]);

        $this->getJson('/api/mcp/manifest')->assertUnauthorized();

        $this->assertSame(0, McpCallLog::count());
    }
}
