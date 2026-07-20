<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Accepted-by migration behavioral tests for order_price_quotes.
 *
 * Verifies the additive nullable FK (accepted_by_user_id) works on both SQLite
 * and PostgreSQL, is nullable, nulls on accepted-user deletion, rejects an
 * invalid FK, and that the migration can roll back. No production migration is
 * executed; these run only against the test databases.
 */
final class AcceptedByMigrationTest extends TestCase
{
    use RefreshDatabase;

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
            'payment_status' => 'not_required',
            'currency' => 'NOK',
            'source' => 'public_manual_quote',
            'locale' => 'en',
            'metadata' => ['intake' => ['quote_type' => true]],
        ]);
    }

    public function test_accepted_by_column_is_nullable_and_present(): void
    {
        $this->assertTrue(Schema::hasColumn('order_price_quotes', 'accepted_by_user_id'));

        $order = $this->makeOrder();
        $user = User::factory()->create();
        $quote = OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-' . \Illuminate\Support\Str::random(10),
            'status' => 'quote_prepared',
            'currency' => 'NOK',
            'subtotal' => 100.00,
            'fees_total' => 0.00,
            'discounts_total' => 0.00,
            'tax_total' => 0.00,
            'total' => 100.00,
            'accepted_at' => null,
            'accepted_by_user_id' => null,
        ]);

        // Nullable FK accepts null.
        $this->assertNull($quote->accepted_by_user_id);
        $quote->refresh();
        $this->assertNull($quote->accepted_by_user_id);
    }

    public function test_accepted_by_accepts_valid_user(): void
    {
        $order = $this->makeOrder();
        $user = User::factory()->create();
        $quote = OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-' . \Illuminate\Support\Str::random(10),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100.00,
            'fees_total' => 0.00,
            'discounts_total' => 0.00,
            'tax_total' => 0.00,
            'total' => 100.00,
            'accepted_at' => now(),
            'accepted_by_user_id' => $user->id,
        ]);

        $quote->refresh();
        $this->assertSame($user->id, $quote->accepted_by_user_id);
        $this->assertSame($user->id, $quote->acceptedBy?->id);
    }

    public function test_accepted_user_deletion_nulls_accepted_by(): void
    {
        $order = $this->makeOrder();
        $user = User::factory()->create();
        $quote = OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-' . \Illuminate\Support\Str::random(10),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100.00,
            'fees_total' => 0.00,
            'discounts_total' => 0.00,
            'tax_total' => 0.00,
            'total' => 100.00,
            'accepted_at' => now(),
            'accepted_by_user_id' => $user->id,
        ]);

        $user->delete();

        $quote->refresh();
        $this->assertNull($quote->accepted_by_user_id);
        // Quote and (if any) snapshot remain; only the FK is nulled.
        $this->assertNotNull(OrderPriceQuote::find($quote->id));
    }

    public function test_invalid_accepted_by_fk_rejected(): void
    {
        $order = $this->makeOrder();
        $this->expectException(\Throwable::class);
        OrderPriceQuote::create([
            'order_id' => $order->id,
            'quote_number' => 'Q-' . \Illuminate\Support\Str::random(10),
            'status' => 'quote_accepted',
            'currency' => 'NOK',
            'subtotal' => 100.00,
            'fees_total' => 0.00,
            'discounts_total' => 0.00,
            'tax_total' => 0.00,
            'total' => 100.00,
            'accepted_at' => now(),
            'accepted_by_user_id' => 9_999_999, // non-existent user
        ]);
    }

    public function test_migration_rolls_back(): void
    {
        $this->assertTrue(Schema::hasColumn('order_price_quotes', 'accepted_by_user_id'));

        $this->artisan('migrate:rollback', ['--path' => 'database/migrations/2026_07_20_160000_add_accepted_by_user_id_to_order_price_quotes_table.php'])
            ->assertExitCode(0);

        $this->assertFalse(Schema::hasColumn('order_price_quotes', 'accepted_by_user_id'));

        // Re-run to leave the schema in the applied state for subsequent tests.
        $this->artisan('migrate', ['--path' => 'database/migrations/2026_07_20_160000_add_accepted_by_user_id_to_order_price_quotes_table.php'])
            ->assertExitCode(0);

        $this->assertTrue(Schema::hasColumn('order_price_quotes', 'accepted_by_user_id'));
    }
}
