<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Rewards;

use App\Filament\Resources\RewardGrantReversals\RewardGrantReversalResource;
use App\Filament\Resources\RewardPointRedemptions\RewardPointRedemptionResource;
use App\Models\RewardGrantReversal;
use App\Models\RewardPointRedemption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RewardReadOnlyAdminResourcesTest extends TestCase
{
    use RefreshDatabase;

    private function viewer(bool $allowed): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        if ($allowed) {
            $role = Role::findOrCreate('support', 'web');
            $role->givePermissionTo(Permission::findOrCreate('rewards.view', 'web'));
            $role->givePermissionTo(Permission::findOrCreate('admin.dashboard.view', 'web'));
            $user->assignRole($role);
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    public function test_resources_require_rewards_view_permission(): void
    {
        $denied = $this->viewer(false);
        $this->actingAs($denied);
        $this->assertFalse(RewardPointRedemptionResource::canAccess());
        $this->assertFalse(RewardGrantReversalResource::canAccess());
        $this->get('/admin/reward-point-redemptions')->assertForbidden();
        $this->get('/admin/reward-grant-reversals')->assertForbidden();

        $allowed = $this->viewer(true);
        $this->actingAs($allowed);
        $this->assertTrue(RewardPointRedemptionResource::canAccess());
        $this->assertTrue(RewardGrantReversalResource::canAccess());
        $this->get('/admin/reward-point-redemptions')->assertOk();
        $this->get('/admin/reward-grant-reversals')->assertOk();
    }

    public function test_resources_expose_only_index_and_view_pages_and_no_mutation_authority(): void
    {
        foreach ([RewardPointRedemptionResource::class, RewardGrantReversalResource::class] as $resource) {
            $this->assertSame(['index', 'view'], array_keys($resource::getPages()));
            $this->assertFalse($resource::canCreate());
            $this->assertFalse($resource::canEdit(new ($resource::getModel())));
            $this->assertFalse($resource::canDelete(new ($resource::getModel())));
            $this->assertFalse($resource::canDeleteAny());
        }
    }

    public function test_filtered_and_view_routes_render_without_mutating_rewards_tables(): void
    {
        $this->actingAs($this->viewer(true));
        $before = [RewardPointRedemption::count(), RewardGrantReversal::count()];

        $this->get('/admin/reward-point-redemptions?tableFilters[status][value]=reserved')->assertOk();
        $this->get('/admin/reward-grant-reversals?tableFilters[scope][value]=full')->assertOk();

        $this->assertSame($before, [RewardPointRedemption::count(), RewardGrantReversal::count()]);
    }

    public function test_snapshot_presenter_recursively_redacts_sensitive_and_internal_ore_values(): void
    {
        $snapshot = [
            'basis' => ['event' => 'refund', 'customer_email' => 'private@example.test'],
            'authorization' => 'Bearer secret',
            'card_number' => '4242',
            'eligible_amount_ore' => 12345,
            'nested' => ['api_token' => 'secret', 'points' => 40],
        ];

        $sanitized = RewardGrantReversalResource::sanitizeSnapshot($snapshot);
        $this->assertSame('refund', $sanitized['basis']['event']);
        $this->assertSame(40, $sanitized['nested']['points']);
        $this->assertArrayNotHasKey('customer_email', $sanitized['basis']);
        $this->assertArrayNotHasKey('authorization', $sanitized);
        $this->assertArrayNotHasKey('card_number', $sanitized);
        $this->assertArrayNotHasKey('eligible_amount_ore', $sanitized);
        $this->assertArrayNotHasKey('api_token', $sanitized['nested']);
    }
}
