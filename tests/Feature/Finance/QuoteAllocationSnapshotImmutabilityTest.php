<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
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

/**
 * Application-level immutability (works on both SQLite and PostgreSQL via the
 * model boot() guards) plus SQLite-specific behaviors. PostgreSQL trigger
 * enforcement is covered separately.
 */
final class QuoteAllocationSnapshotImmutabilityTest extends TestCase
{
    use RefreshDatabase;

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

    private function makeQuote(Order $order): OrderPriceQuote
    {
        return OrderPriceQuote::create([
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
        ]);
    }

    private function createSnapshot(Order $order, OrderPriceQuote $quote, User $user): OrderPriceQuoteAllocationSnapshot
    {
        return $this->service->create(
            $order,
            $quote,
            $user,
            [['code' => 'service', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []]],
            'test',
        );
    }

    public function test_create_still_works(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();

        $snap = $this->createSnapshot($order, $quote, $user);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
        $this->assertSame(10000, $snap->eligible_bikube_owned_amount_ore);
    }

    public function test_eloquent_update_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $this->expectException(SnapshotDomainException::class);
        try {
            $snap->update(['source' => 'tampered']);
        } catch (SnapshotDomainException $e) {
            $this->assertSame('snapshot_immutable', $e->reasonCode);
            throw $e;
        }
    }

    public function test_eloquent_delete_rejected(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $this->expectException(SnapshotDomainException::class);
        try {
            $snap->delete();
        } catch (SnapshotDomainException $e) {
            $this->assertSame('snapshot_immutable', $e->reasonCode);
            throw $e;
        }
    }

    public function test_accepted_by_deletion_nulls_fk(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $user->delete();
        $snap->refresh();
        $this->assertNull($snap->accepted_by_user_id, 'accepted_by FK must null on user deletion');
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_idempotent_identical_retry_returns_same_row(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $first = $this->createSnapshot($order, $quote, $user);
        $second = $this->createSnapshot($order, $quote, $user);
        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_resolver_still_works(): void
    {
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $result = $this->service->resolveTrustedForAcceptedQuote($order, $quote);
        $this->assertTrue($result['ok']);
        $this->assertSame($snap->id, $result['snapshot']->id);
    }

    public function test_sqlite_does_not_execute_postgresql_trigger_sql(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('SQLite-only assertion.');
        }
        // On SQLite the trigger migration is a no-op; create + read path is intact.
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);
        $this->assertNotNull($snap->id);
    }
}
