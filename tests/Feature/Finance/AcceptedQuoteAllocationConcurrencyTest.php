<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\ServiceScenario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Feature\Finance\SnapshotTriggerControl;

/**
 * Real PostgreSQL concurrency tests for AcceptedQuoteAllocationSnapshotService.
 *
 * RefreshDatabase wraps the test in a transaction. To let independent worker
 * processes (separate DB connections) observe the order/quote we create, we
 * COMMIT those supporting rows explicitly before spawning workers. tearDown
 * removes them so the shared test DB stays clean.
 */
final class AcceptedQuoteAllocationConcurrencyTest extends TestCase
{
    use RefreshDatabase;
    use SnapshotTriggerControl;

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

    protected function tearDown(): void
    {
        $this->withSnapshotTriggerDisabled(function (): void {
            DB::table('order_price_quote_allocation_snapshots')->delete();
            DB::table('order_price_quotes')->delete();
            DB::table('orders')->delete();
            DB::table('users')->where('email', 'like', '%@example.test')->delete();
        });
        parent::tearDown();
    }

    public function test_concurrent_identical_creation_one_row_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL concurrency only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        DB::commit(); // release so worker processes can see these committed rows

        $results = $this->runConcurrentWorkers($order->id, $quote->id, $user->id, 'identical', 2);

        $snapIds = [];
        foreach ($results as $r) {
            $this->assertStringStartsWith('SNAP:', $r, 'worker must succeed, got: ' . $r);
            $snapIds[] = (int) substr($r, 5);
        }
        $this->assertSame(2, count($snapIds));
        $this->assertSame($snapIds[0], $snapIds[1], 'both workers resolved to same snapshot');
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_price_quotes', 1);
        $this->assertDatabaseCount('reward_point_ledger', 0);
    }

    public function test_concurrent_divergent_creation_one_row_conflict_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL concurrency only.');
        }
        $order = $this->makeOrder();
        $quote = $this->makeQuote($order);
        $user = User::factory()->create();
        DB::commit();

        $results = $this->runConcurrentWorkers($order->id, $quote->id, $user->id, 'divergent', 2);

        $snapResults = array_filter($results, fn ($r) => str_starts_with($r, 'SNAP:'));
        $conflictResults = array_filter($results, fn ($r) => str_starts_with($r, 'ERR:duplicate_content_conflict'));

        $this->assertSame(1, count($snapResults), 'exactly one worker succeeds: ' . implode('|', $results));
        $this->assertSame(1, count($conflictResults), 'exactly one worker conflicts: ' . implode('|', $results));
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);
    }

    /** @return array<int,string> */
    private function runConcurrentWorkers(int $orderId, int $quoteId, int $userId, string $mode, int $count): array
    {
        $worker = base_path('tests/Feature/Finance/snapshot_concurrency_worker.php');
        $env = $_ENV;
        $env['DB_CONNECTION'] = 'pgsql';
        $env['DB_DATABASE'] = 'bikube_test';

        $procs = [];
        $pipesMap = [];
        foreach (range(1, $count) as $i) {
            $spec = [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']];
            $variant = $i === 1 ? 'a' : 'b';
            $cmd = [PHP_BINARY, $worker, (string) $orderId, (string) $quoteId, (string) $userId, $mode, $variant];
            $procs[$i] = proc_open($cmd, $spec, $pipes, null, $env);
            fclose($pipes[0]);
            $pipesMap[$i] = $pipes;
        }

        $outputs = [];
        foreach (range(1, $count) as $i) {
            $out = stream_get_contents($pipesMap[$i][1]);
            $err = stream_get_contents($pipesMap[$i][2]);
            proc_close($procs[$i]);
            $line = trim($out);
            if ($line === '' && $err !== '') {
                $line = 'FAIL:stderr:' . trim($err);
            }
            $outputs[] = $line;
        }
        return $outputs;
    }
}
