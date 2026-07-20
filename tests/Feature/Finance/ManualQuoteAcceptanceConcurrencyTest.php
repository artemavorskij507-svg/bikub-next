<?php

declare(strict_types=1);

namespace Tests\Feature\Finance;

use App\Models\Order;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Tests\Feature\Finance\SnapshotTriggerControl;

/**
 * Real PostgreSQL concurrency tests for atomic acceptance snapshot creation via
 * ManualQuoteService::accept(). Two independent processes (separate DB
 * connections) accept the same prepared typed quote.
 *
 * Identical requests: one accepted quote, one snapshot, both callers resolve
 * consistently, no duplicate side effects.
 * Divergent requests: one valid result maximum, the conflicting caller gets a
 * stable domain conflict, quote + snapshot remain internally consistent.
 */
final class ManualQuoteAcceptanceConcurrencyTest extends TestCase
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
            'payment_status' => 'not_required',
            'currency' => 'NOK',
            'source' => 'public_manual_quote',
            'locale' => 'en',
            'metadata' => ['intake' => ['quote_type' => true]],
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

    public function test_concurrent_identical_acceptance_one_snapshot_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL concurrency only.');
        }
        $order = $this->makeOrder();
        $user = User::factory()->create();
        $quote = app(ManualQuoteService::class)->prepare($order, $user, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [[
                'code' => 'svc_1',
                'label' => 'BiKuBe service fee',
                'category' => 'service_fee',
                'amount_ore' => 10000,
                'revenue_owner' => 'bikube',
                'rewards_eligible' => true,
                'refundable' => false,
                'source' => 'manual_quote_preparation',
                'calculation_version' => 'v1',
                'metadata' => [],
            ]],
        ]);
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
        $this->assertSame(1, OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $quote->id)->count());
        $this->assertDatabaseCount('reward_point_ledger', 0);
        $accepted = OrderPriceQuote::findOrFail($quote->id);
        $this->assertSame('quote_accepted', $accepted->status);
        $this->assertNotNull($accepted->accepted_at);
        $this->assertSame($user->id, $accepted->accepted_by_user_id);
    }

    public function test_concurrent_divergent_acceptance_one_result_conflict_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL concurrency only.');
        }
        $order = $this->makeOrder();
        $user = User::factory()->create();
        $quote = app(ManualQuoteService::class)->prepare($order, $user, [
            'subtotal' => '100.00',
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => '100.00',
            'currency' => 'NOK',
            'canonical_lines' => [[
                'code' => 'svc_1',
                'label' => 'BiKuBe service fee',
                'category' => 'service_fee',
                'amount_ore' => 10000,
                'revenue_owner' => 'bikube',
                'rewards_eligible' => true,
                'refundable' => false,
                'source' => 'manual_quote_preparation',
                'calculation_version' => 'v1',
                'metadata' => [],
            ]],
        ]);
        DB::commit();

        $results = $this->runConcurrentWorkers($order->id, $quote->id, $user->id, 'divergent', 2);

        $snapResults = array_filter($results, fn ($r) => str_starts_with($r, 'SNAP:'));
        $conflictResults = array_filter($results, fn ($r) => str_starts_with($r, 'ERR:') || str_starts_with($r, 'VALIDATION:'));

        $this->assertSame(1, count($snapResults), 'exactly one worker succeeds: ' . implode('|', $results));
        $this->assertSame(1, count($conflictResults), 'exactly one worker fails closed: ' . implode('|', $results));
        $this->assertDatabaseCount('order_price_quote_allocation_snapshots', 1);

        $accepted = OrderPriceQuote::findOrFail($quote->id);
        $this->assertSame('quote_accepted', $accepted->status);
        $this->assertNotNull($accepted->accepted_at);
    }

    /** @return array<int,string> */
    private function runConcurrentWorkers(int $orderId, int $quoteId, int $userId, string $mode, int $count): array
    {
        $worker = base_path('tests/Feature/Finance/acceptance_concurrency_worker.php');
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
