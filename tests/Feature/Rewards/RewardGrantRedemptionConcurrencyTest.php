<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\Order;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemption;
use App\Models\RewardPointRedemptionAllocation;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Rewards\RewardSafetyContract;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('pg')]
final class RewardGrantRedemptionConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('PostgreSQL only.');
        }
        $this->assertSame('testing', app()->environment());
        $this->assertSame('bikube_test', DB::connection()->getDatabaseName());
        $this->artisan('migrate:fresh', ['--database' => 'pgsql'])->run();
    }

    protected function tearDown(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->artisan('migrate:fresh', ['--database' => 'pgsql'])->run();
        }
        parent::tearDown();
    }

    private function fixture(): Order
    {
        $u = User::factory()->create();
        $s = ServiceScenario::firstOrCreate(['scenario_key' => 'test.redemption.concurrent'], ['slug' => 'test-redemption-concurrent', 'title' => 'Test', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active']);
        $o = Order::create(['order_number' => 'RC-'.uniqid(), 'customer_id' => $u->id, 'service_scenario_id' => $s->id, 'service_scenario_key' => $s->scenario_key, 'customer_name' => 'T', 'customer_email' => 't@example.test', 'status' => 'submitted', 'payment_status' => 'not_required', 'currency' => 'NOK', 'source' => 'public_manual_quote', 'locale' => 'en', 'metadata' => ['intake' => ['quote_type' => true]]]);
        $quotes = app(ManualQuoteService::class);
        $quotes->prepare($o, $u, ['subtotal' => '100.00', 'fees_total' => '0', 'tax_total' => '0', 'total' => '100.00', 'currency' => 'NOK', 'canonical_lines' => [['code' => 'svc', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []]]]);
        $quotes->accept($o, $u);
        $actor = User::factory()->create();
        $rules = [
            'program_enabled' => true, 'earning_enabled' => true,
            'redemption_enabled' => true, 'referrals_enabled' => false,
            'points_per_nok' => 1, 'points_per_completed_order' => 0,
            'minimum_order_ore' => 0, 'pending_days' => 0,
            'expiry_days' => 365, 'expiring_window_days' => 30,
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
        $p = RewardProgramPolicyVersion::create(['version' => 1, 'state' => 'draft', 'effective_from' => now()->subMinute(), 'creation_reason' => 'test', 'created_by' => $actor->id, 'rules' => $rules]);
        $p->forceFill(['state' => 'active', 'activated_by' => $actor->id, 'activated_at' => now(), 'activation_reason' => 'test'])->save();
        RewardProgramSafetyState::create([
            'policy_version_id' => $p->id,
            'contract_checksum' => app(RewardSafetyContract::class)->checksum($p->rules),
            'kill_switch_engaged' => false, 'generation' => 2,
            'reason_code' => 'concurrency_fixture_disengaged',
            'changed_by' => $actor->id, 'changed_at' => now(),
        ]);
        RewardLoyaltyBalance::create(['user_id' => $u->id, 'points_balance' => 500, 'points_pending' => 0, 'points_lifetime_earned' => 500, 'points_lifetime_spent' => 0, 'points_expired' => 0, 'status' => 'active']);
        RewardCompletedOrderGrant::create(['uuid' => (string) Str::uuid(), 'user_id' => $u->id, 'order_id' => $o->id, 'accepted_quote_snapshot_id' => OrderPriceQuoteAllocationSnapshot::where('order_id', $o->id)->value('id'), 'policy_version_id' => $p->id, 'earning_event_key' => 'race:'.uniqid(), 'state' => 'available', 'points_awarded' => 500, 'points_remaining' => 500, 'points_redeemed' => 0, 'points_expired' => 0, 'points_reversed' => 0, 'eligible_amount_ore' => 10000, 'matures_at' => now()->subDay(), 'available_at' => now()->subDay(), 'expires_at' => now()->addDay(), 'policy_snapshot' => $p->auditState(), 'eligibility_snapshot' => []]);

        return $o;
    }

    private function worker(int $orderId, int $points): array
    {
        $cmd = 'php '.escapeshellarg(base_path('tests/Feature/Rewards/redemption_concurrency_worker.php')).' reserve '.$orderId.' '.$points;
        $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);

        return [$proc, $pipes];
    }

    private function finish($proc, array $pipes): array
    {
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($proc), $out, $err];
    }

    public function test_real_external_process_double_reserve_is_single_and_divergent_does_not_overwrite(): void
    {
        $order = $this->fixture();
        [$a,$ap] = $this->worker($order->id, 200);
        [$b,$bp] = $this->worker($order->id, 200);
        $this->assertSame(0, $this->finish($a, $ap)[0]);
        $this->assertSame(0, $this->finish($b, $bp)[0]);
        $this->assertSame(1, RewardPointRedemption::where('order_id', $order->id)->count());
        $this->assertSame(1, RewardPointRedemptionAllocation::count());
        $r = RewardPointRedemption::firstOrFail();
        $this->assertSame(200, $r->allocated_points);
        $balance = RewardLoyaltyBalance::where('user_id', $r->user_id)->firstOrFail();
        $this->assertSame(300, $balance->points_balance);
        $this->assertSame(200, $balance->points_pending);
        $grant = RewardCompletedOrderGrant::firstOrFail();
        $this->assertSame(300, $grant->points_remaining);
        $this->assertSame(200, $grant->points_redeemed);
        $this->assertSame(1, RewardPointLedger::where('idempotency_key', 'grant-redemption-reserve:'.$r->id)->count());
        [$c,$cp] = $this->worker($order->id, 300);
        [$code,$out] = $this->finish($c, $cp);
        $this->assertSame(0, $code);
        $this->assertSame('reservation_request_conflict', json_decode($out, true)['reason']);
        $this->assertSame(200, $r->refresh()->requested_points);
        $this->assertSame(300, $balance->refresh()->points_balance);
        try {
            DB::table('reward_point_redemption_allocations')->where('id', RewardPointRedemptionAllocation::value('id'))->update(['points_allocated' => 100]);
            $this->fail('PostgreSQL append-only trigger must reject allocation tamper.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', $e->getMessage());
        }
    }

    private function actionWorker(string $action, int $id, ?string $key = null): array
    {
        $cmd = 'php '.escapeshellarg(base_path('tests/Feature/Rewards/redemption_concurrency_worker.php')).' '.escapeshellarg($action).' '.$id.($key === null ? '' : ' '.escapeshellarg($key));
        $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        return [$proc, $pipes];
    }

    public function test_real_external_process_expiry_vs_reserve_fails_closed_without_deadlock(): void
    {
        $order = $this->fixture();
        $grant = RewardCompletedOrderGrant::firstOrFail();
        DB::table($grant->getTable())->where('id', $grant->id)->update(['expires_at' => now()->subMinute()]);
        [$a,$ap] = $this->actionWorker('expire', $grant->id);
        [$b,$bp] = $this->worker($order->id, 200);
        $this->assertSame(0, $this->finish($a, $ap)[0]);
        [$reserveCode, $reserveOut] = $this->finish($b, $bp);
        $this->assertSame(0, $reserveCode);
        $this->assertFalse(json_decode($reserveOut, true)['ok']);
        $this->assertSame(RewardCompletedOrderGrant::STATE_EXPIRED, $grant->refresh()->state);
        $this->assertDatabaseCount('reward_point_redemptions', 0);
    }

    public function test_real_external_process_expiry_vs_release_has_no_deadlock_and_preserves_invariant(): void
    {
        $order = $this->fixture();
        $redemption = app(\App\Services\Rewards\RewardGrantRedemptionService::class)->reserve($order, 200)['redemption'];
        $grant = RewardCompletedOrderGrant::firstOrFail();
        DB::table($grant->getTable())->where('id', $grant->id)->update(['expires_at' => now()->subMinute()]);
        [$a,$ap] = $this->actionWorker('expire', $grant->id);
        [$b,$bp] = $this->actionWorker('release', $redemption->id);
        $this->assertSame(0, $this->finish($a, $ap)[0]);
        $this->assertSame(0, $this->finish($b, $bp)[0]);
        $grant->refresh();
        $this->assertSame($grant->points_awarded, $grant->points_remaining + $grant->points_redeemed + $grant->points_expired + $grant->points_reversed);
        $this->assertSame(RewardCompletedOrderGrant::STATE_EXPIRED, $grant->state);
    }

    public function test_real_external_process_expiry_vs_spend_has_no_deadlock_and_terminalizes(): void
    {
        $order = $this->fixture();
        $redemption = app(\App\Services\Rewards\RewardGrantRedemptionService::class)->reserve($order, 200)['redemption'];
        $grant = RewardCompletedOrderGrant::firstOrFail();
        DB::table($grant->getTable())->where('id', $grant->id)->update(['expires_at' => now()->subMinute()]);
        [$a,$ap] = $this->actionWorker('expire', $grant->id);
        [$b,$bp] = $this->actionWorker('spend', $redemption->id);
        $this->assertSame(0, $this->finish($a, $ap)[0]);
        $this->assertSame(0, $this->finish($b, $bp)[0]);
        $grant->refresh();
        $this->assertSame(RewardCompletedOrderGrant::STATE_EXPIRED, $grant->state);
        $this->assertSame($grant->points_awarded, $grant->points_remaining + $grant->points_redeemed + $grant->points_expired + $grant->points_reversed);
    }

    public function test_real_external_process_reversal_idempotency_under_contention(): void
    {
        $this->fixture();
        $grant = RewardCompletedOrderGrant::firstOrFail();
        $snapshot = $grant->policy_snapshot;
        $snapshot['rules']['earning_reversal_mode'] = 'debt';
        $snapshot['rules']['max_reward_debt_points'] = 1000;
        DB::table($grant->getTable())->where('id', $grant->id)->update(['policy_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
        $grant->refresh();
        [$a,$ap] = $this->actionWorker('reverse', $grant->id, 'race-same-key');
        [$b,$bp] = $this->actionWorker('reverse', $grant->id, 'race-same-key');
        $this->assertSame(0, $this->finish($a, $ap)[0]);
        $this->assertSame(0, $this->finish($b, $bp)[0]);
        $this->assertDatabaseCount('reward_grant_reversals', 1);
        $this->assertSame(1, RewardPointLedger::where('idempotency_key', 'reward-grant-reversal:race-same-key')->count());
    }
}
