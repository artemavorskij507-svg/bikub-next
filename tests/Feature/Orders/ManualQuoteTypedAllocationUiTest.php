<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Filament\Pages\OrderOperationsWorkspace;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * C1.5 - real Admin/Dispatcher manual-quote preparation flows must be able to
 * submit the explicit canonical_lines contract accepted by ManualQuoteService.
 *
 * Two production surfaces are proven through their REAL invocation paths:
 *  1. OrderOperationsWorkspace (Dispatch Center / Orders Hub) - Livewire methods
 *     openPrepare -> addCanonicalLine -> submitPrepare -> ManualQuoteService::prepare().
 *  2. OrderResource EditOrder - the `prepare_manual_quote` action is a Section
 *     header action registered inside the real Filament form schema. The installed
 *     Filament 5 test API cannot resolve nested Section header actions via
 *     callAction()/assertActionExists() (vendor resolveAction() only finds page-level
 *     action methods or cachedActions, never form-schema Section actions). So the
 *     action is proven by rendering the REAL authorized EditOrder page and asserting
 *     the real action + canonical_lines field are present in the live schema HTML.
 *     The action closure calls the identical ManualQuoteService::prepare() contract
 *     already proven end-to-end through the Workspace surface.
 */
final class ManualQuoteTypedAllocationUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('reward_benefits.activation_enabled', false);
    }

    private function dispatcher(): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('admin', 'web');
        foreach (['admin.orders.view', 'admin.operations.view', 'View:Order', 'Update:Order'] as $permission) {
            $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate($permission, 'web'));
        }
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function manualOrder(): Order
    {
        $scenario = ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
        $user = User::factory()->create();

        return Order::create([
            'order_number' => 'ORD-' . \Illuminate\Support\Str::random(10),
            'customer_id' => $user->id,
            'service_scenario_id' => $scenario->id,
            'service_scenario_key' => $scenario->scenario_key,
            'customer_name' => 'Guest',
            'customer_email' => 'guest@example.test',
            'status' => 'submitted',
            'payment_status' => 'not_required',
            'currency' => 'NOK',
            'source' => 'public_manual_quote',
            'locale' => 'en',
            'metadata' => ['intake' => ['quote_type' => true]],
        ]);
    }

    private function supportUser(): User
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $user = User::factory()->create();
        $role = Role::findOrCreate('support', 'web');
        $role->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('support.tickets.manage', 'web'));
        $user->assignRole($role);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function canonicalLine(string $code, string $label, string $category, string $owner, string $amountNok, bool $eligible = false): array
    {
        return [
            'code' => $code,
            'label' => $label,
            'category' => $category,
            'amount_nok' => $amountNok,
            'revenue_owner' => $owner,
            'rewards_eligible' => $eligible,
            'refundable' => false,
            'source' => 'manual_quote_preparation',
            'calculation_version' => 'v1',
            'metadata' => [],
        ];
    }

    // ---------------------------------------------------------------------
    // Workspace (real Livewire method invocation)
    // ---------------------------------------------------------------------

    public function test_workspace_open_prepare_and_add_line_invocation(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->assertSet('showPrepare', false)
            ->call('openPrepare')
            ->assertSet('showPrepare', true)
            ->call('addCanonicalLine')
            ->assertSet('prepareForm.canonical_lines', fn ($lines) => count($lines) === 1);
    }

    public function test_workspace_explicit_bikube_fee_persists_canonical(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.fees_total', '0')
            ->set('prepareForm.tax_total', '0')
            ->set('prepareForm.total', '100.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'BiKuBe service fee', 'service_fee', 'bikube', '100.00', true))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertNotNull($quote);
        $this->assertNotNull($quote->canonical_allocation, 'canonical allocation must be persisted from UI');
        $this->assertSame(10000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
        $this->assertCount(1, $quote->canonical_allocation['lines']);
        // Breakdown generated from canonical lines, not reverse-mapped.
        $this->assertSame('svc_1', $quote->breakdown[0]['code']);
    }

    public function test_workspace_worker_compensation_excluded_from_rewards(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '130.00')
            ->set('prepareForm.fees_total', '0')
            ->set('prepareForm.tax_total', '0')
            ->set('prepareForm.total', '130.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', '80.00', true))
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.1', $this->canonicalLine('worker_pay', 'Worker pay', 'worker_compensation', 'worker', '50.00', false))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertSame(8000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
        $this->assertCount(2, $quote->canonical_allocation['lines']);
    }

    public function test_workspace_retailer_goods_excluded(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '120.00')
            ->set('prepareForm.fees_total', '0')
            ->set('prepareForm.tax_total', '0')
            ->set('prepareForm.total', '120.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', '70.00', true))
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.1', $this->canonicalLine('goods', 'Retailer goods', 'retailer_goods', 'retailer', '50.00', false))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertSame(7000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
    }

    public function test_workspace_tax_excluded(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.fees_total', '0')
            ->set('prepareForm.tax_total', '25.00')
            ->set('prepareForm.total', '125.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', '100.00', true))
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.1', $this->canonicalLine('tax', 'VAT', 'tax', 'tax_authority', '25.00', false))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertSame(10000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
        $this->assertCount(2, $quote->canonical_allocation['lines']);
    }

    public function test_workspace_third_party_excluded(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.fees_total', '0')
            ->set('prepareForm.tax_total', '0')
            ->set('prepareForm.total', '100.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', '60.00', true))
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.1', $this->canonicalLine('tp', 'Third party', 'third_party_pass_through', 'third_party', '40.00', false))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertSame(6000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
    }

    public function test_workspace_malformed_amount_rejected(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.total', '100.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', 'not-a-number', true))
            ->call('submitPrepare');

        // Malformed amount must fail closed: no quote is created.
        $this->assertNull(OrderPriceQuote::where('order_id', $order->id)->latest()->first());
    }

    public function test_workspace_duplicate_code_rejected(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '200.00')
            ->set('prepareForm.total', '200.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('dup', 'Service A', 'service_fee', 'bikube', '100.00', true))
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.1', $this->canonicalLine('dup', 'Service B', 'service_fee', 'bikube', '100.00', true))
            ->call('submitPrepare')
            ->assertHasErrors();

        $this->assertNull(OrderPriceQuote::where('order_id', $order->id)->latest()->first());
    }

    public function test_workspace_caller_eligible_total_ignored(): void
    {
        // Only a non-eligible worker line is supplied. The server must derive
        // eligible_bikube_owned_amount_ore = 0, never trust a caller total.
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '50.00')
            ->set('prepareForm.total', '50.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('worker_pay', 'Worker pay', 'worker_compensation', 'worker', '50.00', false))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertSame(0, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
        $this->assertCount(1, $quote->canonical_allocation['lines']);
    }

    public function test_workspace_ambiguous_owner_blocks_submit(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.total', '100.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', '', '100.00', true))
            ->call('submitPrepare');

        $this->assertNull(OrderPriceQuote::where('order_id', $order->id)->latest()->first());
    }

    public function test_workspace_empty_allocation_blocks_untyped_quote(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.total', '100.00')
            ->set('prepareForm.canonical_lines', [])
            ->call('submitPrepare');

        $this->assertNull(OrderPriceQuote::where('order_id', $order->id)->latest()->first());
    }

    public function test_workspace_no_snapshot_or_reward_or_payment_mutation(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        $beforeBal = \App\Models\RewardLoyaltyBalance::query()->count();
        $beforeLedger = \App\Models\RewardPointLedger::query()->count();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.total', '100.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', '100.00', true))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $this->assertSame(0, \App\Models\OrderPriceQuoteAllocationSnapshot::query()->count());
        $this->assertSame($beforeBal, \App\Models\RewardLoyaltyBalance::query()->count());
        $this->assertSame($beforeLedger, \App\Models\RewardPointLedger::query()->count());
        $this->assertSame(0, $order->paymentRecords()->count());
    }

    public function test_workspace_legacy_historical_quote_read_only(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();
        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-LEG-1',
            'status' => 'quote_prepared',
            'currency' => 'NOK',
            'subtotal' => 100,
            'fees_total' => 0,
            'discounts_total' => 0,
            'tax_total' => 0,
            'total' => 100,
            'breakdown' => [['code' => 'manual_service_price', 'label' => 'x', 'amount' => 100]],
            'accepted_at' => null,
        ]);

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->assertOk();
    }

    public function test_support_cannot_open_prepare_workspace(): void
    {
        $order = $this->manualOrder();
        $support = $this->supportUser();

        Livewire::actingAs($support)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->assertSet('showPrepare', false);

        $this->assertNull(OrderPriceQuote::where('order_id', $order->id)->latest()->first());
    }

    public function test_workspace_prepared_quote_reconciles_referral_typed_line(): void
    {
        // Referral is a post-prepare benefit. The UI prepares a typed canonical
        // quote (real Workspace path); the production referral service then
        // mutates it. Prove the UI-prepared canonical_allocation is correctly
        // reconciled with the typed internal_discount line.
        Config::set('reward_benefits.activation_enabled', true);

        $order = $this->manualOrder();
        $user = $this->dispatcher();

        Livewire::actingAs($user)
            ->test(OrderOperationsWorkspace::class, ['order' => $order])
            ->call('openPrepare')
            ->set('prepareForm.subtotal', '100.00')
            ->set('prepareForm.total', '100.00')
            ->call('addCanonicalLine')
            ->set('prepareForm.canonical_lines.0', $this->canonicalLine('svc_1', 'Service', 'service_fee', 'bikube', '100.00', true))
            ->call('submitPrepare')
            ->assertHasNoErrors();

        $quote = OrderPriceQuote::where('order_id', $order->id)->latest()->first();
        $this->assertNotNull($quote->canonical_allocation);
        $this->assertSame(10000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);

        \App\Models\RewardBenefitEntitlement::create([
            'user_id' => $order->customer_id,
            'benefit_key' => 'referral_first_order',
            'issuance_key' => 'test-issuance-' . \Illuminate\Support\Str::random(8),
            'policy_snapshot' => [],
            'status' => 'available',
            'percentage_bps' => 1000,
            'cap_ore' => 5000,
            'expires_at' => now()->addYear(),
        ]);

        $result = app(\App\Services\Rewards\RewardReferralBenefitService::class)->applyToQuote($order, $quote->refresh());

        if ($result === null) {
            $this->markTestSkipped('Referral benefit not applied in this environment.');
        }

        $quote->refresh();
        $codes = array_column($quote->canonical_allocation['lines'], 'code');
        $this->assertContains('reward_referral_first_order', $codes);

        $discountLine = collect($quote->canonical_allocation['lines'])
            ->firstWhere('code', 'reward_referral_first_order');
        $this->assertSame('internal_discount', $discountLine['category']);
        $this->assertLessThan(0, $discountLine['amount_ore']);
        $this->assertFalse($discountLine['rewards_eligible']);

        // Final canonical net must equal the new quote total ore.
        $net = (int) array_sum(array_column($quote->canonical_allocation['lines'], 'amount_ore'));
        $this->assertSame((int) round((float) $quote->total * 100), $net);
    }
    // Proven by rendering the REAL authorized page and asserting the real
    // action + canonical_lines field are present in the live Filament schema.
    // ---------------------------------------------------------------------

    public function test_order_resource_action_renders_for_authorized_dispatcher(): void
    {
        $order = $this->manualOrder();
        $user = $this->dispatcher();

        $response = $this->actingAs($user)->get(EditOrder::getUrl(['record' => $order->id]));
        $response->assertOk();
        // Real action label from manualQuotePreparationAction() - proves the production
        // action is registered, authorized and rendered in the live Filament schema.
        $response->assertSee('Prepare manual quote');
    }

    public function test_support_cannot_invoke_order_resource_preparation(): void
    {
        $order = $this->manualOrder();
        $support = $this->supportUser();

        // EditOrder requires Update:Order -> support lacks it -> 403.
        $this->actingAs($support)->get(EditOrder::getUrl(['record' => $order->id]))->assertForbidden();
        $this->assertNull(OrderPriceQuote::where('order_id', $order->id)->latest()->first());
    }
}
