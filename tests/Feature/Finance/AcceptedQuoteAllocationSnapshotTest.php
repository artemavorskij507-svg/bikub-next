<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\OrderPriceQuoteVersion;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\AcceptedQuoteAllocationSnapshotService;
use App\Services\Finance\CanonicalQuoteChargeAllocator;
use App\Services\Finance\DecimalOreConverter;
use App\Services\Finance\QuoteAllocationChecksumBuilder;
use App\Services\Finance\QuoteTotalReconciler;
use App\Services\Finance\SnapshotDomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Feature\Finance\SnapshotTriggerControl;

final class AcceptedQuoteAllocationSnapshotTest extends TestCase
{
    use RefreshDatabase;
    use SnapshotTriggerControl;

    private AcceptedQuoteAllocationSnapshotService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AcceptedQuoteAllocationSnapshotService(
            new DecimalOreConverter(),
            new CanonicalQuoteChargeAllocator(),
            new QuoteTotalReconciler(),
            new QuoteAllocationChecksumBuilder(),
        );
    }

    private function scenario(): ServiceScenario
    {
        return ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
    }

    private function makeOrder(): Order
    {
        return Order::create([
            'order_number' => 'ORD-' . \Illuminate\Support\Str::random(10),
            'service_scenario_id' => $this->scenario()->id,
            'service_scenario_key' => 'test.snapshot',
            'customer_name' => 'Guest',
            'customer_email' => 'guest@example.test',
            'status' => 'submitted',
            'payment_status' => 'pending',
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ]);
    }

    /** @param array<string,mixed> $over */
    private function makeQuote(Order $order, array $over = []): OrderPriceQuote
    {
        return OrderPriceQuote::create(array_merge([
            'order_id' => $order->id,
            'quote_number' => 'Q-' . \Illuminate\Support\Str::random(10),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100.00,
            'fees_total' => 0.00,
            'discounts_total' => 0.00,
            'tax_total' => 0.00,
            'total' => 100.00,
            'breakdown' => [['code' => 'service', 'label' => 'Service', 'amount' => 100.00]],
            'accepted_at' => now(),
        ], $over));
    }

    /** @return array<int,array<string,mixed>> */
    private function canonicalLines(int $total = 10000): array
    {
        return [
            ['code' => 'service', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => $total, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
        ];
    }

    // ---------------- Creation ----------------

    public function test_accepted_quote_creates_snapshot(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');

        $this->assertInstanceOf(OrderPriceQuoteAllocationSnapshot::class, $snap);
        $this->assertDatabaseHas('order_price_quote_allocation_snapshots', ['id' => $snap->id]);
    }

    public function test_unaccepted_quote_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order, ['status' => 'quote_prepared']);
        $user = User::factory()->create();

        $this->expectException(SnapshotDomainException::class);
        $this->expectExceptionCode(0);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        } catch (SnapshotDomainException $e) {
            $this->assertSame('quote_not_accepted', $e->reasonCode);
            throw $e;
        }
    }

    public function test_declined_quote_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order, ['status' => 'quote_declined']);
        $user = User::factory()->create();

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        } catch (SnapshotDomainException $e) {
            $this->assertSame('quote_not_accepted', $e->reasonCode);
            throw $e;
        }
    }

    public function test_accepted_at_missing_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order, ['accepted_at' => null]);
        $user = User::factory()->create();

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        } catch (SnapshotDomainException $e) {
            $this->assertSame('accepted_at_missing', $e->reasonCode);
            throw $e;
        }
    }

    public function test_wrong_order_quote_rejected(): void
    {
        $order = $this->makeOrder();
        $otherOrder = $this->makeOrder();
        $quote = $this->makeQuote($otherOrder);
        $user = User::factory()->create();

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        } catch (SnapshotDomainException $e) {
            $this->assertSame('quote_order_mismatch', $e->reasonCode);
            throw $e;
        }
    }

    public function test_wrong_order_version_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $otherOrder = $this->makeOrder();
        $version = OrderPriceQuoteVersion::create([
            'order_price_quote_id' => $quote->id,
            'order_id' => $otherOrder->id,
            'version_number' => 1,
            'snapshot' => [],
            'created_by_id' => User::factory()->create()->id,
            'created_at' => now(),
        ]);
        $user = User::factory()->create();

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test', [], $version);
        } catch (SnapshotDomainException $e) {
            $this->assertSame('quote_version_mismatch', $e->reasonCode);
            throw $e;
        }
    }

    public function test_wrong_quote_version_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $otherQuote = $this->makeQuote($order);
        $version = OrderPriceQuoteVersion::create([
            'order_price_quote_id' => $otherQuote->id,
            'order_id' => $order->id,
            'version_number' => 1,
            'snapshot' => [],
            'created_by_id' => User::factory()->create()->id,
            'created_at' => now(),
        ]);
        $user = User::factory()->create();

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test', [], $version);
        } catch (SnapshotDomainException $e) {
            $this->assertSame('quote_version_mismatch', $e->reasonCode);
            throw $e;
        }
    }

    public function test_nullable_version_accepted(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test', [], null);
        $this->assertNull($snap->order_price_quote_version_id);
    }

    public function test_stored_canonical_allocation_exact(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(10000), 'test');

        $this->assertSame(10000, $snap->gross_bikube_eligible_ore);
        $this->assertSame(10000, $snap->eligible_bikube_owned_amount_ore);
        $this->assertSame(0, $snap->internal_discount_ore);
        $this->assertSame(0, $snap->points_redemption_ore);
        $this->assertSame('v1', $snap->calculation_version);
        $this->assertSame([$this->canonicalLines(10000)[0]], $snap->canonical_lines);
    }

    public function test_stored_integer_totals_exact(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order, ['subtotal' => 100.00, 'fees_total' => 5.00, 'discounts_total' => 10.00, 'tax_total' => 25.00, 'total' => 120.00]);
        $user = User::factory()->create();

        // net canonical = 12000 to match the equation subtotal+fees-discounts+tax=total
        $lines = [
            ['code' => 'service', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => 12000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
        ];
        $snap = $this->service->create($order, $quote, $user, $lines, 'test');

        $this->assertSame(10000, $snap->quote_subtotal_ore);
        $this->assertSame(500, $snap->quote_fees_ore);
        $this->assertSame(1000, $snap->quote_discounts_ore);
        $this->assertSame(2500, $snap->quote_tax_ore);
        $this->assertSame(12000, $snap->quote_total_ore);
    }

    public function test_stored_checksum_exact(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');

        $expected = QuoteAllocationChecksumBuilder::build([
            'order_id' => $order->id,
            'quote_id' => $quote->id,
            'quote_version_identity' => null,
            'accepted_at' => $quote->accepted_at,
            'calculation_version' => 'v1',
            'canonical_lines' => $this->canonicalLines(),
            'gross_eligible_ore' => 10000,
            'discount_ore' => 0,
            'points_redemption_ore' => 0,
            'final_eligible_ore' => 10000,
            'quote_subtotal_ore' => 10000,
            'quote_fees_ore' => 0,
            'quote_discounts_ore' => 0,
            'quote_tax_ore' => 0,
            'quote_total_ore' => 10000,
            'source' => 'test',
            'metadata' => [],
        ]);
        $this->assertSame($expected, $snap->checksum);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $snap->checksum);
    }

    public function test_quote_order_payment_rewards_unchanged(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'submitted']);
        $this->assertDatabaseHas('order_price_quotes', ['id' => $quote->id, 'status' => 'quote_accepted']);
        $this->assertDatabaseCount('reward_point_ledger', 0);
        $this->assertDatabaseCount('reward_loyalty_balances', 0);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
        $this->assertNotNull($snap->id);
    }

    // ---------------- Idempotency ----------------

    public function test_identical_retry_returns_same_row(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $a = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        $b = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');

        $this->assertSame($a->id, $b->id);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_changed_canonical_content_conflicts(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $this->service->create($order, $quote, $user, $this->canonicalLines(10000), 'test');

        // Same net (10000) so reconciliation passes; category change alters checksum.
        $altLines = [
            ['code' => 'service', 'label' => 'Service', 'category' => 'delivery_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []],
        ];

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $altLines, 'test');
        } catch (SnapshotDomainException $e) {
            $this->assertSame('duplicate_content_conflict', $e->reasonCode);
            throw $e;
        }
    }

    public function test_changed_metadata_conflicts(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test', ['a' => 1]);

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test', ['a' => 2]);
        } catch (SnapshotDomainException $e) {
            $this->assertSame('duplicate_content_conflict', $e->reasonCode);
            throw $e;
        }
    }

    public function test_changed_source_conflicts(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');

        $this->expectException(SnapshotDomainException::class);
        try {
            $this->service->create($order, $quote, $user, $this->canonicalLines(), 'production');
        } catch (SnapshotDomainException $e) {
            $this->assertSame('duplicate_content_conflict', $e->reasonCode);
            throw $e;
        }
    }

    // ---------------- Resolver ----------------

    public function test_trusted_snapshot_returned(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);

        $this->assertTrue($result['ok']);
        $this->assertSame($snap->id, $result['snapshot']->id);
    }

    public function test_accepted_quote_without_snapshot_fails_closed(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);

        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertFalse($result['ok']);
        $this->assertSame('trusted_snapshot_missing', $result['reason']);
    }

    public function test_unaccepted_quote_fails(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order, ['status' => 'quote_prepared']);

        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertFalse($result['ok']);
        $this->assertSame('quote_not_accepted', $result['reason']);
    }

    public function test_wrong_order_quote_fails(): void
    {
        $order = $this->makeOrder();
        $otherOrder = $this->makeOrder();
        $quote = $this->makeQuote($otherOrder);
        $user = User::factory()->create();
        $this->service->create($otherOrder, $quote, $user, $this->canonicalLines(), 'test');

        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertFalse($result['ok']);
        $this->assertSame('quote_order_mismatch', $result['reason']);
    }

    public function test_tampered_checksum_fails(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        $snap = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->first();
        // tamper stored checksum directly (bypassing immutability guard for test only)
        $this->withSnapshotTriggerDisabled(fn () => DB::table('order_price_quote_allocation_snapshots')->where('id', $snap->id)->update(['checksum' => str_repeat('0', 64)]));

        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertFalse($result['ok']);
        $this->assertSame('snapshot_checksum_invalid', $result['reason']);
    }

    public function test_tampered_identity_fails(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        $snap = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->first();
        // Tamper persisted order_id to a different existing order row (no FK violation)
        // to simulate identity mismatch detected at resolve time.
        $otherOrder = $this->makeOrder();
        $this->withSnapshotTriggerDisabled(fn () => DB::table('order_price_quote_allocation_snapshots')->where('id', $snap->id)->update(['order_id' => $otherOrder->id]));

        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertFalse($result['ok']);
        $this->assertSame('snapshot_identity_mismatch', $result['reason']);
    }

    public function test_legacy_breakdown_ignored(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order, ['breakdown' => [['code' => 'legacy', 'amount' => 999.99, 'label' => 'Legacy']]]);
        $user = User::factory()->create();

        $snap = $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');
        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);

        $this->assertTrue($result['ok']);
        $this->assertSame(10000, $snap->eligible_bikube_owned_amount_ore);
        $this->assertNotSame(99999, $snap->eligible_bikube_owned_amount_ore);
    }

    public function test_resolver_performs_no_writes(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $this->service->create($order, $quote, $user, $this->canonicalLines(), 'test');

        $before = DB::table('order_price_quote_allocation_snapshots')->count();
        $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertSame($before, DB::table('order_price_quote_allocation_snapshots')->count());
    }
}
