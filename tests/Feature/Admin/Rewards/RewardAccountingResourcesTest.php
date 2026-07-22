<?php

declare(strict_types=1);

namespace Tests\Feature\Admin\Rewards;

use App\Filament\Resources\RewardCompletedOrderGrants\Pages\ListRewardCompletedOrderGrants;
use App\Filament\Resources\RewardCompletedOrderGrants\RewardCompletedOrderGrantResource;
use App\Filament\Resources\RewardLoyaltyBalances\RewardLoyaltyBalanceResource;
use App\Filament\Resources\RewardPointLedger\RewardPointLedgerResource;
use App\Models\Order;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardCompletedOrderGrant;
use App\Models\ServiceScenario;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardProgramPolicyVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RewardAccountingResourcesTest extends TestCase
{
    use RefreshDatabase;

    private function viewer(bool $withPermission = true): object
    {
        $userClass = 'App\\Models\\User';
        $viewer = $userClass::factory()->create();
        $viewer->assignRole(Role::findOrCreate('support', 'web'));
        if ($withPermission) {
            $viewer->givePermissionTo(Permission::findOrCreate('rewards.view', 'web'));
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $viewer;
    }

    private function grant(string $state = 'pending', int $version = 1): RewardCompletedOrderGrant
    {
        $userClass = 'App\\Models\\User';
        $customer = $userClass::factory()->create();
        $scenario = ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.admin.reward-resource'],
            ['slug' => 'test-admin-reward-resource', 'title' => 'Admin reward resource', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
        $order = Order::create([
            'order_number' => 'ORD-'.\Illuminate\Support\Str::random(10),
            'customer_id' => $customer->id,
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $scenario->scenario_key,
            'customer_name' => 'Resource Customer',
            'customer_email' => 'resource@example.test',
            'status' => 'submitted',
            'payment_status' => 'not_required',
            'currency' => 'NOK',
            'source' => 'public_manual_quote',
            'locale' => 'en',
            'metadata' => ['intake' => ['quote_type' => true]],
        ]);
        $quoteService = app(\App\Services\Finance\ManualQuoteService::class);
        $quoteService->prepare($order, $customer, [
            'subtotal' => '10.00',
            'fees_total' => '0.00',
            'tax_total' => '0.00',
            'total' => '10.00',
            'currency' => 'NOK',
            'canonical_lines' => [[
                'code' => 'service', 'label' => 'Service', 'category' => 'service_fee',
                'amount_ore' => 1000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true,
                'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => [],
            ]],
        ]);
        $quoteService->accept($order, $customer);
        $snapshot = OrderPriceQuoteAllocationSnapshot::query()->where('order_id', $order->id)->sole();
        $author = $userClass::factory()->create();
        $policy = RewardProgramPolicyVersion::create([
            'version' => $version,
            'rules' => ['points_per_nok' => 10],
            'created_by' => $author->id,
            'creation_reason' => 'resource test',
        ]);

        return RewardCompletedOrderGrant::create([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $snapshot->order->customer_id,
            'order_id' => $snapshot->order_id,
            'accepted_quote_snapshot_id' => $snapshot->id,
            'policy_version_id' => $policy->id,
            'earning_event_key' => 'resource-test-'.$snapshot->order_id,
            'state' => $state,
            'points_awarded' => 100,
            'points_remaining' => 70,
            'points_redeemed' => 20,
            'points_expired' => 5,
            'points_reversed' => 5,
            'eligible_amount_ore' => 1000,
            'matures_at' => now()->addDay(),
            'expires_at' => now()->addYear(),
            'policy_snapshot' => ['version' => $version, 'api_token' => 'must-not-render'],
            'eligibility_snapshot' => ['order_id' => $snapshot->order_id, 'nested' => ['card_number' => 'must-not-render', 'safe' => 'visible']],
        ]);
    }

    public function test_all_three_resources_require_only_rewards_view_and_expose_no_mutations(): void
    {
        $viewer = $this->viewer();
        $supportWithoutPermission = $this->viewer(false);

        foreach ([RewardCompletedOrderGrantResource::class, RewardLoyaltyBalanceResource::class, RewardPointLedgerResource::class] as $resource) {
            $this->actingAs($viewer);
            $this->assertTrue($resource::canAccess());
            $this->assertFalse($resource::canCreate());
            $this->assertFalse($resource::canEdit(new ($resource::getModel())));
            $this->assertFalse($resource::canDelete(new ($resource::getModel())));
            $this->assertFalse($resource::canDeleteAny());

            $this->actingAs($supportWithoutPermission);
            $this->assertFalse($resource::canAccess());
        }
    }

    public function test_grant_list_and_view_routes_render_without_mutation_and_snapshots_are_sanitized(): void
    {
        $viewer = $this->viewer();
        $grant = $this->grant();
        $before = RewardCompletedOrderGrant::query()->count();

        $this->actingAs($viewer)->get('/admin/reward-completed-order-grants')->assertOk();
        $response = $this->actingAs($viewer)->get('/admin/reward-completed-order-grants/'.$grant->getRouteKey())->assertOk();

        $response->assertSee('Lot invariant satisfied')
            ->assertSee('visible')
            ->assertDontSee('must-not-render');
        $this->assertSame($before, RewardCompletedOrderGrant::query()->count());
        $this->assertSame(0, RewardPointLedger::query()->count());
    }

    public function test_grant_filters_cover_lifecycle_policy_order_and_customer(): void
    {
        $viewer = $this->viewer();
        $pending = $this->grant('pending', 1);
        $available = $this->grant('available', 2);

        Livewire::actingAs($viewer)
            ->test(ListRewardCompletedOrderGrants::class)
            ->filterTable('state', 'available')
            ->assertCanSeeTableRecords([$available])
            ->assertCanNotSeeTableRecords([$pending])
            ->resetTableFilters()
            ->filterTable('policy_version_id', $pending->policy_version_id)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$available])
            ->resetTableFilters()
            ->filterTable('order_id', ['order_id' => (string) $available->order_id])
            ->assertCanSeeTableRecords([$available])
            ->assertCanNotSeeTableRecords([$pending])
            ->resetTableFilters()
            ->filterTable('user_id', $pending->user_id)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$available]);
    }

    public function test_balance_labels_keep_available_reserved_redemption_and_debt_separate(): void
    {
        $labels = RewardLoyaltyBalanceResource::pointCounterLabels();

        $this->assertSame('Available points', $labels['points_balance']);
        $this->assertSame('Reserved for redemption', $labels['points_pending']);
        $this->assertSame('Points debt adjustment', $labels['points_debt']);
        $this->assertNotContains('Pending earning', $labels);
    }

    public function test_ledger_has_all_engine_types_source_filters_signed_points_and_immutable_copy(): void
    {
        $this->assertSame([
            'earn', 'spend', 'expire', 'adjust', 'reserve', 'release', 'reverse', 'reversal',
        ], array_keys(RewardPointLedgerResource::entryTypeOptions()));
        $this->assertSame('+25 pts', RewardPointLedgerResource::formatSignedPoints(25));
        $this->assertSame('-25 pts', RewardPointLedgerResource::formatSignedPoints(-25));
        $this->assertSame('0 pts', RewardPointLedgerResource::formatSignedPoints(0));
        $this->assertSame('Immutable points audit trail — entries cannot be changed or deleted.', RewardPointLedgerResource::immutableBanner());
        $this->assertArrayHasKey('completed_order_grant', RewardPointLedgerResource::sourceTypeOptions());
        $this->assertArrayHasKey('grant_redemption', RewardPointLedgerResource::sourceTypeOptions());
        $this->assertArrayHasKey('benefit_redemption', RewardPointLedgerResource::sourceTypeOptions());
    }
}
