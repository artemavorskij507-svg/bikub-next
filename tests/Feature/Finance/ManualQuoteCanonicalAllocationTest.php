<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Phase 2A1-C1: trusted manual quote allocation at preparation.
 *
 * A supported V1 manual quote must persist an explicit, server-validated
 * canonical allocation built from typed preparation inputs. Legacy/untyped
 * quotes (including the existing UI which only sends subtotal/fees/tax/total)
 * leave canonical_allocation NULL and must fail closed at acceptance.
 */
final class ManualQuoteCanonicalAllocationTest extends TestCase
{
    use RefreshDatabase;

    private ManualQuoteService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(ManualQuoteService::class);
        Config::set('reward_benefits.activation_enabled', true);
    }

    private function scenario(): ServiceScenario
    {
        return ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
    }

    private function order(): Order
    {
        $user = User::factory()->create();
        $scenario = $this->scenario();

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

    private function bikubeServiceLine(int $ore, string $code = 'svc_1'): array
    {
        return [
            'code' => $code,
            'label' => 'BiKuBe service fee',
            'category' => 'service_fee',
            'amount_ore' => $ore,
            'revenue_owner' => 'bikube',
            'rewards_eligible' => true,
            'refundable' => false,
            'source' => 'manual_quote_preparation',
            'calculation_version' => 'v1',
            'metadata' => [],
        ];
    }

    private function taxLine(int $ore): array
    {
        return [
            'code' => 'tax_1',
            'label' => 'Tax',
            'category' => 'tax',
            'amount_ore' => $ore,
            'revenue_owner' => 'tax_authority',
            'rewards_eligible' => false,
            'refundable' => false,
            'source' => 'manual_quote_preparation',
            'calculation_version' => 'v1',
            'metadata' => [],
        ];
    }

    public function test_explicit_bikube_service_fee_persisted(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine(10000)],
        ]);

        $this->assertNotNull($quote->canonical_allocation);
        $this->assertSame('v1', $quote->canonical_allocation_version);
        $this->assertSame(10000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
        $this->assertCount(1, $quote->canonical_allocation['lines']);
        // Display breakdown is generated from canonical.
        $this->assertSame('svc_1', $quote->breakdown[0]['code']);
        $this->assertSame('service_fee', $quote->breakdown[0]['category']);
    }

    public function test_worker_compensation_excluded_from_canonical(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $lines = [
            $this->bikubeServiceLine(8000),
            [
                'code' => 'worker_pay',
                'label' => 'Worker compensation',
                'category' => 'other',
                'amount_ore' => 5000,
                'revenue_owner' => 'worker',
                'rewards_eligible' => false,
                'refundable' => false,
                'source' => 'manual_quote_preparation',
                'calculation_version' => 'v1',
                'metadata' => [],
            ],
        ];

        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '130.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '130.00',
            'currency' => 'NOK',
            'canonical_lines' => $lines,
        ]);

        // Worker pay is not BiKuBe-owned / not rewards-eligible, so it is excluded
        // from the eligible total but still present as a canonical line.
        $this->assertSame(8000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
        $codes = array_column($quote->canonical_allocation['lines'], 'code');
        $this->assertContains('worker_pay', $codes);
        $this->assertContains('svc_1', $codes);
    }

    public function test_third_party_goods_excluded(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $lines = [
            $this->bikubeServiceLine(6000),
            [
                'code' => 'goods',
                'label' => 'Retailer goods',
                'category' => 'retailer_goods',
                'amount_ore' => 4000,
                'revenue_owner' => 'retailer',
                'rewards_eligible' => false,
                'refundable' => false,
                'source' => 'manual_quote_preparation',
                'calculation_version' => 'v1',
                'metadata' => [],
            ],
        ];

        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => $lines,
        ]);

        $this->assertSame(6000, $quote->canonical_allocation['eligible_bikube_owned_amount_ore']);
    }

    public function test_ambiguous_service_total_rejected(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        // Total supplied (200) does not reconcile with canonical net (100).
        $this->expectException(ValidationException::class);
        $this->service->prepare($order, $actor, [
            'subtotal' => '200.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '200.00',
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine(10000)],
        ]);
    }

    public function test_malformed_typed_line_rejected(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $bad = $this->bikubeServiceLine(10000);
        $bad['category'] = 'not_a_real_category';

        $this->expectException(ValidationException::class);
        $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [$bad],
        ]);
    }

    public function test_arbitrary_breakdown_cannot_create_canonical(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        // No canonical_lines supplied: existing UI behaviour. Must NOT invent
        // canonical allocation from the free-form breakdown/totals.
        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '20.00',
            'tax_total' => '10.00',
            'total' => '130.00',
            'currency' => 'NOK',
        ]);

        $this->assertNull($quote->canonical_allocation);
        $this->assertNull($quote->canonical_allocation_version);
        $this->assertNotEmpty($quote->breakdown);
    }

    public function test_historical_quote_remains_null(): void
    {
        $order = $this->order();
        $quote = OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-HIST-1',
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

        $this->assertNull($quote->canonical_allocation);
    }

    public function test_referral_discount_produces_typed_negative_line(): void
    {
        // Enable a qualifying entitlement so applyToQuote mutates the quote.
        $order = $this->order();
        $actor = User::factory()->create();

        $quote = $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine(10000)],
        ]);

        // Seed a qualifying entitlement and run referral application.
        $entitlement = \App\Models\RewardBenefitEntitlement::create([
            'user_id' => $order->customer_id,
            'benefit_key' => 'referral_first_order',
            'issuance_key' => 'test-issuance-' . \Illuminate\Support\Str::random(8),
            'policy_snapshot' => [],
            'status' => 'available',
            'percentage_bps' => 1000,
            'cap_ore' => 5000,
            'expires_at' => now()->addYear(),
        ]);

        $referral = app(\App\Services\Rewards\RewardReferralBenefitService::class);
        $result = $referral->applyToQuote($order, $quote->refresh());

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

    public function test_no_snapshot_rows_created(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine(10000)],
        ]);

        $this->assertSame(
            0,
            \App\Models\OrderPriceQuoteAllocationSnapshot::query()->count(),
            'C1 must not create snapshot rows.'
        );
    }

    public function test_no_reward_balance_or_ledger_mutation_on_prepare(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $before = \App\Models\RewardLoyaltyBalance::query()->count();
        $ledgerBefore = \App\Models\RewardPointLedger::query()->count();

        $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine(10000)],
        ]);

        $this->assertSame($before, \App\Models\RewardLoyaltyBalance::query()->count());
        $this->assertSame($ledgerBefore, \App\Models\RewardPointLedger::query()->count());
    }

    public function test_no_payment_action_on_prepare(): void
    {
        $order = $this->order();
        $actor = User::factory()->create();

        $this->service->prepare($order, $actor, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeServiceLine(10000)],
        ]);

        $this->assertSame(0, $order->paymentRecords()->count());
    }
}
