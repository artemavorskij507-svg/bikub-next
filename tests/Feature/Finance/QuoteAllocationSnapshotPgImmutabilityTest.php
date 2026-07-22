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
use Tests\Feature\Finance\SnapshotTriggerControl;

/**
 * PostgreSQL append-only trigger enforcement and FK cascade-conflict resolution.
 * These tests run only on pgsql; on SQLite they are skipped.
 */
final class QuoteAllocationSnapshotPgImmutabilityTest extends TestCase
{
    use RefreshDatabase;
    use SnapshotTriggerControl;

    private AcceptedQuoteAllocationSnapshotService $service;

    private function assertPostgresTestEnvironment(): void
    {
        $database = DB::connection()->getDatabaseName();

        $this->assertSame('testing', app()->environment());
        $this->assertSame('bikube_test', $database);
        $this->assertNotSame('bikube_next', $database);
    }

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

    public function test_direct_update_rejected_by_trigger(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL trigger only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::transaction(function () use ($snap): void {
                DB::statement("UPDATE order_price_quote_allocation_snapshots SET source = 'tampered' WHERE id = ?", [$snap->id]);
            });
        } catch (\Throwable $e) {
            $thrown = true;
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
        $this->assertTrue($thrown, 'direct UPDATE must be rejected by trigger');
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_direct_delete_rejected_by_trigger(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL trigger only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::transaction(function () use ($snap): void {
                DB::statement("DELETE FROM order_price_quote_allocation_snapshots WHERE id = ?", [$snap->id]);
            });
        } catch (\Throwable $e) {
            $thrown = true;
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
        $this->assertTrue($thrown, 'direct DELETE must be rejected by trigger');
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_query_builder_update_rejected_by_trigger(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL trigger only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::transaction(function () use ($snap): void {
                DB::table('order_price_quote_allocation_snapshots')->where('id', $snap->id)->update(['source' => 'x']);
            });
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_query_builder_delete_rejected_by_trigger(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL trigger only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::transaction(function () use ($snap): void {
                DB::table('order_price_quote_allocation_snapshots')->where('id', $snap->id)->delete();
            });
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown);
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    public function test_order_delete_rejected(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL FK restrict only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::transaction(function () use ($order): void {
                $order->delete();
            });
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'deleting order with immutable snapshot must be rejected (restrict)');
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_quote_delete_rejected(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL FK restrict only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::transaction(function () use ($quote): void {
                $quote->delete();
            });
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'deleting quote with immutable snapshot must be rejected (restrict)');
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
        $this->assertDatabaseCount('order_price_quotes', 1);
    }

    public function test_snapshot_remains_readable_after_fk_rejects(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL FK restrict only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        try { DB::transaction(fn () => $order->delete()); } catch (\Throwable $e) {}
        try { DB::transaction(fn () => $quote->delete()); } catch (\Throwable $e) {}

        $reread = OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->first();
        $this->assertNotNull($reread);
        $this->assertSame($snap->id, $reread->id);
    }

    public function test_migration_rollback_removes_table(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }

        $this->assertPostgresTestEnvironment();

        // Exact-path rollback in dependency order: safety gates,
        // reversal/allocation, grant, trigger, snapshot table.
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_22_210000_create_reward_safety_gates.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_22_120000_add_reward_grant_reversal_foundation.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_20_170000_create_reward_completed_order_grants_table.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_19_211500_add_append_only_trigger_to_allocation_snapshots.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_19_210000_create_order_price_quote_allocation_snapshots_table.php',
            '--force' => true,
        ])->assertExitCode(0);

        $grantTable = DB::selectOne("SELECT to_regclass('public.reward_completed_order_grants') AS t");
        $snapshotTable = DB::selectOne("SELECT to_regclass('public.order_price_quote_allocation_snapshots') AS t");
        $triggerFunction = DB::selectOne("SELECT proname FROM pg_proc WHERE proname = 'reject_order_price_quote_allocation_snapshot_changes'");

        $this->assertNull($grantTable->t);
        $this->assertNull($snapshotTable->t);
        $this->assertEmpty($triggerFunction, 'append-only trigger function must be removed on rollback');
        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.order_price_quotes') AS t")->t);
        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.orders') AS t")->t);
        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.reward_program_policy_versions') AS t")->t);
    }

    public function test_re_migration_restores_protection(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }

        $this->assertPostgresTestEnvironment();

        // Exact-path rollback in dependency order.
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_22_210000_create_reward_safety_gates.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_22_120000_add_reward_grant_reversal_foundation.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_20_170000_create_reward_completed_order_grants_table.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_19_211500_add_append_only_trigger_to_allocation_snapshots.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate:rollback', [
            '--path' => 'database/migrations/2026_07_19_210000_create_order_price_quote_allocation_snapshots_table.php',
            '--force' => true,
        ])->assertExitCode(0);

        // Exact-path re-up in dependency order: table, trigger, grant,
        // reversal/allocation, then safety gates.
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_19_210000_create_order_price_quote_allocation_snapshots_table.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_19_211500_add_append_only_trigger_to_allocation_snapshots.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_20_170000_create_reward_completed_order_grants_table.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_21_120000_create_reward_point_redemption_allocations.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_22_120000_add_reward_grant_reversal_foundation.php',
            '--force' => true,
        ])->assertExitCode(0);
        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_07_22_210000_create_reward_safety_gates.php',
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.order_price_quote_allocation_snapshots') AS t")->t);
        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.reward_completed_order_grants') AS t")->t);
        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.order_price_quotes') AS t")->t);
        $this->assertNotNull(DB::selectOne("SELECT to_regclass('public.orders') AS t")->t);

        $triggerFunction = DB::selectOne("SELECT proname FROM pg_proc WHERE proname = 'reject_order_price_quote_allocation_snapshot_changes'");
        $updateTrigger = DB::selectOne("SELECT tgname FROM pg_trigger WHERE tgname = 'trg_reject_snapshot_update' AND NOT tgisinternal");
        $deleteTrigger = DB::selectOne("SELECT tgname FROM pg_trigger WHERE tgname = 'trg_reject_snapshot_delete' AND NOT tgisinternal");
        $foreignKey = DB::selectOne(<<<'SQL'
            SELECT con.conname
            FROM pg_constraint con
            JOIN pg_class child ON child.oid = con.conrelid
            JOIN pg_class parent ON parent.oid = con.confrelid
            WHERE con.contype = 'f'
              AND child.relname = 'reward_completed_order_grants'
              AND parent.relname = 'order_price_quote_allocation_snapshots'
            SQL);

        $this->assertNotEmpty($triggerFunction, 'append-only trigger function restored');
        $this->assertNotNull($updateTrigger, 'append-only update trigger restored');
        $this->assertNotNull($deleteTrigger, 'append-only delete trigger restored');
        $this->assertNotNull($foreignKey, 'grant-to-snapshot foreign key restored');

        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $thrown = false;
        try {
            DB::statement("DELETE FROM order_price_quote_allocation_snapshots WHERE id = ?", [$snap->id]);
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'protection restored after re-migration');
    }

    public function test_trigger_restored_after_successful_bypass(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $this->withSnapshotTriggerDisabled(fn () => null);

        // Trigger must be active again after the bypass callback completed normally.
        $thrown = false;
        try {
            DB::transaction(fn () => DB::statement("DELETE FROM order_price_quote_allocation_snapshots WHERE id = ?", [$snap->id]));
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'trigger active again after successful bypass');
    }

    public function test_trigger_restored_after_exception_in_bypass(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        $snap = $this->createSnapshot($order, $quote, $user);

        $caught = false;
        try {
            $this->withSnapshotTriggerDisabled(function () use ($snap): void {
                throw new \RuntimeException('callback failure');
            });
        } catch (\RuntimeException $e) {
            $caught = true;
        }
        $this->assertTrue($caught, 'bypass exception propagates');

        // Trigger must still be active after the bypass callback threw.
        $thrown = false;
        try {
            DB::transaction(fn () => DB::statement("DELETE FROM order_price_quote_allocation_snapshots WHERE id = ?", [$snap->id]));
        } catch (\Throwable $e) {
            $thrown = true;
        }
        $this->assertTrue($thrown, 'trigger active again after exceptional bypass');
    }
}
