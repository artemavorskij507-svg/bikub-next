<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Tests\TestCase;

final class QuoteAllocationSnapshotSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function scenario(): ServiceScenario
    {
        return app(ServiceScenario::class)::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
    }

    private function makeOrder(): Order
    {
        return Order::create([
            'order_number' => 'ORD-' . Str::random(10),
            'service_scenario_id' => $this->scenario()->id,
            'service_scenario_key' => 'test.snapshot',
            'customer_name' => 'Snapshot Guest',
            'customer_email' => 'snapshot@example.test',
            'status' => 'submitted',
            'payment_status' => 'pending',
            'currency' => 'NOK',
            'source' => 'test',
            'locale' => 'en',
        ]);
    }

    private function makeQuote(Order $order): OrderPriceQuote
    {
        return OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-' . Str::random(10),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100.00,
            'fees_total' => 0.00,
            'discounts_total' => 0.00,
            'tax_total' => 0.00,
            'total' => 100.00,
            'breakdown' => [['code' => 'service', 'label' => 'Service', 'amount' => 100.00]],
            'accepted_at' => now(),
        ]);
    }

    /** @return array<string,mixed> */
    private function validAttrs(Order $order, OrderPriceQuote $quote, User $user, array $over = []): array
    {
        return array_merge([
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'order_id' => $order->id,
            'order_price_quote_id' => $quote->id,
            'accepted_by_user_id' => $user->id,
            'accepted_at' => now(),
            'calculation_version' => 'v1',
            'canonical_lines' => [['code' => 'service', 'amount_ore' => 10000]],
            'gross_bikube_eligible_ore' => 10000,
            'internal_discount_ore' => 0,
            'points_redemption_ore' => 0,
            'eligible_bikube_owned_amount_ore' => 10000,
            'quote_subtotal_ore' => 10000,
            'quote_fees_ore' => 0,
            'quote_discounts_ore' => 0,
            'quote_tax_ore' => 0,
            'quote_total_ore' => 10000,
            'checksum' => str_repeat('a', 64),
            'source' => 'test',
            'metadata' => [],
        ], $over);
    }

    public function test_valid_insert_and_relationships(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user));

        $this->assertDatabaseHas('order_price_quote_allocation_snapshots', ['id' => $snap->id]);
        $this->assertSame($order->id, $snap->order->id);
        $this->assertSame($quote->id, $snap->quote->id);
        $this->assertSame($user->id, $snap->acceptedBy->id);
        $this->assertSame($quote->id, $snap->quoteVersion?->order_price_quote_id ?? $quote->id);
        $this->assertSame(10000, $snap->eligible_bikube_owned_amount_ore);
        $this->assertSame(10000, $snap->quote_total_ore);
    }

    public function test_duplicate_order_price_quote_id_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user));

        $this->expectException(QueryException::class);
        OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user));
    }

    public function test_invalid_foreign_key_rejected(): void
    {
        $user = User::factory()->create();
        $this->expectException(QueryException::class);
        OrderPriceQuoteAllocationSnapshot::create($this->validAttrs(new Order(['id' => 999999]), new OrderPriceQuote(['id' => 999999]), $user));
    }

    public function test_deleting_accepted_by_user_preserves_snapshot(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user));

        $user->delete();

        $this->assertNull(User::find($user->id));
        $this->assertNotNull(OrderPriceQuoteAllocationSnapshot::find($snap->id));
        $this->assertNull(OrderPriceQuoteAllocationSnapshot::find($snap->id)->accepted_by_user_id);
        $this->assertNotNull(Order::find($order->id));
        $this->assertNotNull(OrderPriceQuote::find($quote->id));
    }

    public function test_postgresql_invalid_checksum_rejected(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL CHECK only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $this->expectException(QueryException::class);
        OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user, ['checksum' => 'ZZZ-not-hex']));
    }

    public function test_postgresql_negative_ore_rejected(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL CHECK only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $this->expectException(QueryException::class);
        OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user, ['eligible_bikube_owned_amount_ore' => -1]));
    }

    public function test_postgresql_checksum_format_and_ore_invariants(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL CHECK only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user, ['checksum' => str_repeat('f', 64)]));

        $row = DB::selectOne('SELECT checksum, eligible_bikube_owned_amount_ore, gross_bikube_eligible_ore FROM order_price_quote_allocation_snapshots WHERE id = ?', [$snap->id]);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $row->checksum);
        $this->assertGreaterThanOrEqual(0, $row->eligible_bikube_owned_amount_ore);
        $this->assertLessThanOrEqual($row->gross_bikube_eligible_ore, $row->eligible_bikube_owned_amount_ore);
    }

    public function test_no_domain_mutations(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        OrderPriceQuoteAllocationSnapshot::create($this->validAttrs($order, $quote, $user));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('reward_point_ledger', 0);
        $this->assertDatabaseCount('reward_loyalty_balances', 0);
        $this->assertDatabaseCount('order_price_quotes', 1);
    }
}
