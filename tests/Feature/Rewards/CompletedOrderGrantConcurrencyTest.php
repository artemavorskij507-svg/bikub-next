<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\OrderPriceQuote;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Rewards\CompletedOrderGrantService;
use App\Services\Rewards\RewardSafetyContract;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Real PostgreSQL multi-process concurrency for one pending grant per order.
 *
 * Two worker processes attempt to create the completed-order grant for the
 * same order simultaneously. Exactly one row must result (unique
 * earning_event_key). A divergent re-call must not overwrite the original.
 *
 * Runs only on PostgreSQL (uses real concurrent connections, committed data so
 * the external worker processes can observe the order).
 *
 * Migrations are managed with `migrate:fresh` (DROP + up, no down()) on the
 * isolated test database. This avoids an unrelated pre-existing migration
 * down() whose PostgreSQL constraint name mismatches the live schema; that
 * migration is out of scope for this slice and must not be touched.
 */
#[Group('pg')]
final class CompletedOrderGrantConcurrencyTest extends TestCase
{
    private ManualQuoteService $quoteService;
    private CompletedOrderGrantService $grantService;

    protected function setUp(): void
    {
        parent::setUp();

        // Real multi-process concurrency requires PostgreSQL (committed data
        // visible to external worker processes). Skip elsewhere.
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Real concurrency test requires PostgreSQL.');
        }

        // Committed migrations (fresh DROP+up, no broken down()) so workers in
        // separate connections see the schema/data.
        $this->artisan('migrate:fresh', ['--database' => 'pgsql'])->run();
        $this->quoteService = $this->app->make(ManualQuoteService::class);
        $this->grantService = $this->app->make(CompletedOrderGrantService::class);
        Config::set('reward_benefits.activation_enabled', true);
    }

    protected function tearDown(): void
    {
        // Reset the isolated test database (DROP + up, no broken down()).
        if (DB::getDriverName() === 'pgsql') {
            $this->artisan('migrate:fresh', ['--database' => 'pgsql'])->run();
        }
        parent::tearDown();
    }

    private function buildScenario(int $eligibleOre = 1099): Order
    {
        $customer = User::factory()->create();
        $scenario = ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
        $order = Order::create([
            'order_number' => 'ORD-' . \Illuminate\Support\Str::random(10),
            'customer_id' => $customer->id,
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
        $this->quoteService->prepare($order, $customer, [
            'subtotal' => number_format($eligibleOre / 100, 2, '.', ''),
            'fees_total' => '0', 'tax_total' => '0',
            'total' => number_format($eligibleOre / 100, 2, '.', ''),
            'currency' => 'NOK',
            'canonical_lines' => [['code' => 'svc_1', 'label' => 'x', 'category' => 'service_fee', 'amount_ore' => $eligibleOre, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'manual_quote_preparation', 'calculation_version' => 'v1', 'metadata' => []]],
        ]);
        $this->quoteService->accept($order, $customer);
        $order->update(['status' => 'completed', 'completed_at' => now()]);
        OrderCompletionProof::create([
            'order_id' => $order->id, 'proof_type' => 'text', 'status' => 'accepted',
            'accepted_at' => now(), 'reviewed_by_customer_id' => $customer->id,
            'worker_id' => User::factory()->create()->id,
        ]);
        $rules = [
            'program_enabled' => true, 'earning_enabled' => true,
            'redemption_enabled' => false, 'referrals_enabled' => false,
            'points_per_nok' => 10, 'points_per_completed_order' => 5,
            'minimum_order_ore' => 0, 'pending_days' => 0,
            'expiry_days' => 1, 'expiring_window_days' => 1,
            'points_per_nok_redemption' => 100, 'maximum_redemption_percent' => 20,
            'earning_reversal_mode' => 'debt', 'max_reward_debt_points' => 1000,
            'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 1000000,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo', 'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => 100000,
                'pilot_cohort_enforced' => false, 'pilot_participant_limit' => 100,
                'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false, 'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block', 'pending_maturity' => 'block',
                    'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow', 'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow', 'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 0, 'referred_customer_points' => 0,
                'qualification_order_count' => 1, 'minimum_qualifying_order_ore' => 0,
                'monthly_referrer_reward_cap_points' => 1,
                'reward_delay_days' => 30, 'reverse_rewards_on_refund' => true,
            ],
        ];
        $actor = User::factory()->create();
        $policy = RewardProgramPolicyVersion::create([
            'version' => 1, 'state' => 'draft', 'effective_from' => now()->subMinute(),
            'created_by' => $actor->id, 'creation_reason' => 'concurrency',
            'rules' => $rules,
        ]);
        $policy->forceFill(['state' => 'active', 'activated_by' => $actor->id, 'activated_at' => now(), 'effective_from' => $policy->effective_from ?? now(), 'activation_reason' => 'concurrency'])->save();
        RewardProgramSafetyState::create([
            'policy_version_id' => $policy->id,
            'contract_checksum' => app(RewardSafetyContract::class)->checksum($policy->rules),
            'kill_switch_engaged' => false, 'generation' => 2,
            'reason_code' => 'concurrency_fixture_disengaged',
            'changed_by' => $actor->id, 'changed_at' => now(),
        ]);

        return $order;
    }

    private function assertWorkerDbIsTest(): void
    {
        $this->assertSame('pgsql', DB::getDriverName());
        $db = DB::connection()->getDatabaseName();
        $this->assertSame('bikube_test', $db, 'Workers would target the test DB only.');
        $this->assertSame('testing', app()->environment());
        $this->assertNotEquals('bikube_next', $db, 'Must never touch the production database.');
    }

    private function spawnWorker(int $orderId, int $sleep): array
    {
        $cmd = 'php ' . escapeshellarg(base_path('tests/Feature/Rewards/grant_concurrency_worker.php')) . ' ' . $orderId . ' ' . $sleep;
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($cmd, $descriptors, $pipes);
        return [$proc, $pipes];
    }

    private function drain($proc, array $pipes): int
    {
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);
        if ($code !== 0 && $code !== 1) {
            fwrite(STDERR, "WORKER EXIT $code: $err\n");
        }
        return $code;
    }

    public function test_real_concurrent_duplicate_create_yields_one_row(): void
    {
        if (version_compare(phpversion(), '8.1', '<') || DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Real concurrency test requires PHP 8.1+ and PostgreSQL.');
        }

        $this->assertWorkerDbIsTest();

        $order = $this->buildScenario();
        $orderId = $order->id;

        // Prove committed visibility to workers.
        $this->assertNotNull(Order::find($orderId), 'Order must be committed/visible to workers.');
        $this->assertNotNull(
            OrderCompletionProof::where('order_id', $orderId)->where('status', 'accepted')->first(),
            'Accepted proof must be committed/visible to workers.'
        );
        $this->assertNotNull(
            RewardProgramPolicyVersion::where('state', 'active')->first(),
            'Active policy must be committed/visible to workers.'
        );
        $this->assertNotNull(
            OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $order->latestPriceQuote()->id)->first(),
            'Trusted snapshot must be committed/visible to workers.'
        );

        $balanceBefore = RewardLoyaltyBalance::count();
        $ledgerBefore = RewardPointLedger::count();
        $orderStatusBefore = Order::find($orderId)->status->value;

        // Two concurrent workers; worker B waits so worker A commits first.
        [$procA, $pipesA] = $this->spawnWorker($orderId, 0);
        [$procB, $pipesB] = $this->spawnWorker($orderId, 1);
        $this->drain($procA, $pipesA);
        $this->drain($procB, $pipesB);

        $count = RewardCompletedOrderGrant::where('order_id', $orderId)->count();
        $this->assertSame(1, $count, 'Concurrent duplicate create must produce exactly one grant row.');

        $grant = RewardCompletedOrderGrant::where('order_id', $orderId)->first();
        $this->assertSame('completed-order:' . $orderId, $grant->earning_event_key);
        $this->assertSame('pending', $grant->state);
        $this->assertSame(105, $grant->points_awarded);
        $this->assertNotNull($grant->uuid, 'Grant must carry exactly one UUID.');
        $this->assertSame(1, RewardCompletedOrderGrant::where('uuid', $grant->uuid)->count());

        // No protected-table mutations.
        $this->assertSame($balanceBefore, RewardLoyaltyBalance::count());
        $this->assertSame($ledgerBefore, RewardPointLedger::count());
        $this->assertSame($orderStatusBefore, Order::find($orderId)->status->value);

        // A post-concurrency caller sees the existing record.
        $after = $this->grantService->createPendingGrant($order);
        $this->assertSame('already_recorded', $after['reason']);
        $this->assertFalse($after['created']);
    }

    public function test_divergent_concurrent_create_keeps_original_grant(): void
    {
        if (version_compare(phpversion(), '8.1', '<') || DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Real concurrency test requires PHP 8.1+ and PostgreSQL.');
        }

        $this->assertWorkerDbIsTest();

        $order = $this->buildScenario();
        $orderId = $order->id;

        // Establish the canonical grant first (105 points).
        $first = $this->grantService->createPendingGrant($order);
        $this->assertTrue($first['ok']);
        $this->assertSame(105, $first['grant']->points_awarded);

        // A worker now attempts the same event key (idempotent path). The
        // original grant survives; the losing caller gets a stable result.
        [$procB, $pipesB] = $this->spawnWorker($orderId, 0);
        $code = $this->drain($procB, $pipesB);
        $this->assertContains($code, [0, 1], 'Losing caller must not error out.');

        $count = RewardCompletedOrderGrant::where('order_id', $orderId)->count();
        $this->assertSame(1, $count, 'Divergent/duplicate create must not add a second row.');

        $survivor = RewardCompletedOrderGrant::where('order_id', $orderId)->first();
        $this->assertSame(105, $survivor->points_awarded, 'Original policy/eligibility truth must not be overwritten.');
        $this->assertSame($first['grant']->id, $survivor->id);
        $this->assertSame('pending', $survivor->state);
    }
    private function spawnLifecycleWorker(int $grantId, string $action): array
    {
        $cmd = 'php '.escapeshellarg(base_path('tests/Feature/Rewards/grant_lifecycle_concurrency_worker.php')).' '.$grantId.' '.escapeshellarg($action);
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($cmd, $descriptors, $pipes);
        return [$proc, $pipes];
    }

    public function test_real_concurrent_lifecycle_transitions_credit_and_expire_once(): void
    {
        $this->assertWorkerDbIsTest();
        $past = now()->subDays(2)->startOfSecond();
        \Illuminate\Support\Facades\Date::setTestNow($past);
        $order = $this->buildScenario();
        $grant = $this->grantService->createPendingGrant($order)['grant'];
        \Illuminate\Support\Facades\Date::setTestNow();

        [$a, $ap] = $this->spawnLifecycleWorker($grant->id, 'mature');
        [$b, $bp] = $this->spawnLifecycleWorker($grant->id, 'mature');
        $this->assertSame(0, $this->drain($a, $ap));
        $this->assertSame(0, $this->drain($b, $bp));
        $grant->refresh();
        $balance = RewardLoyaltyBalance::where('user_id', $grant->user_id)->firstOrFail();
        $this->assertSame('available', $grant->state);
        $this->assertSame(105, $balance->points_balance);
        $this->assertSame(105, $balance->points_lifetime_earned);
        $this->assertSame(0, $balance->points_pending);
        $this->assertSame(1, RewardPointLedger::where('source_type', 'completed_order_grant')->where('source_id', $grant->id)->where('entry_type', 'earn')->count());

        [$a, $ap] = $this->spawnLifecycleWorker($grant->id, 'expire');
        [$b, $bp] = $this->spawnLifecycleWorker($grant->id, 'expire');
        $this->assertSame(0, $this->drain($a, $ap));
        $this->assertSame(0, $this->drain($b, $bp));
        $grant->refresh(); $balance->refresh();
        $this->assertSame('expired', $grant->state);
        $this->assertSame(0, $grant->points_remaining);
        $this->assertSame(105, $grant->points_expired);
        $this->assertSame(0, $balance->points_balance);
        $this->assertSame(105, $balance->points_expired);
        $this->assertSame(1, RewardPointLedger::where('source_type', 'completed_order_grant')->where('source_id', $grant->id)->where('entry_type', 'expire')->count());
        $this->assertSame($grant->points_awarded, $grant->points_remaining + $grant->points_redeemed + $grant->points_expired + $grant->points_reversed);
    }

}
