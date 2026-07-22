<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\Order;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\RewardPointRedemptionAllocation;
use App\Models\RewardPointRedemption;
use App\Models\RewardProgramPolicyVersion;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Rewards\RewardGrantLifecycleService;
use App\Services\Rewards\RewardGrantRedemptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class RewardGrantRedemptionTest extends TestCase
{
    use RefreshDatabase;

    private RewardGrantRedemptionService $service;

    private ManualQuoteService $quotes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(RewardGrantRedemptionService::class);
        $this->quotes = $this->app->make(ManualQuoteService::class);
    }

    private function setupTruth(int $eligible = 10000): array
    {
        $u = User::factory()->create();
        $s = ServiceScenario::firstOrCreate(['scenario_key' => 'test.redemption'], ['slug' => 'test-redemption', 'title' => 'Test', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active']);
        $o = Order::create(['order_number' => 'R-'.uniqid(), 'customer_id' => $u->id, 'service_scenario_id' => $s->id, 'service_scenario_key' => $s->scenario_key, 'customer_name' => 'T', 'customer_email' => 't@example.test', 'status' => 'submitted', 'payment_status' => 'not_required', 'currency' => 'NOK', 'source' => 'public_manual_quote', 'locale' => 'en', 'metadata' => ['intake' => ['quote_type' => true]]]);
        $q = $this->quotes->prepare($o, $u, ['subtotal' => number_format($eligible / 100, 2, '.', ''), 'fees_total' => '0', 'tax_total' => '0', 'total' => number_format($eligible / 100, 2, '.', ''), 'currency' => 'NOK', 'canonical_lines' => [['code' => 'svc', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => $eligible, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []]]]);
        $this->quotes->accept($o, $u);
        $p = RewardProgramPolicyVersion::create(['version' => 1, 'state' => 'draft', 'effective_from' => now()->subMinute(), 'creation_reason' => 'test', 'created_by' => User::factory()->create()->id, 'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'redemption_enabled' => true, 'referrals_enabled' => false, 'points_per_nok' => 1, 'points_per_completed_order' => 0, 'minimum_order_ore' => 0, 'pending_days' => 0, 'expiry_days' => 365, 'points_per_nok_redemption' => 100, 'maximum_redemption_percent' => 20, 'referrals' => ['referrer_points' => 0, 'referred_customer_points' => 0, 'qualification_order_count' => 1, 'reward_delay_days' => 0]]]);
        $p->forceFill(['state' => 'active', 'activated_by' => User::factory()->create()->id, 'activated_at' => now(), 'activation_reason' => 'test'])->save();
        RewardLoyaltyBalance::create(['user_id' => $u->id, 'points_balance' => 5000, 'points_pending' => 0, 'points_lifetime_earned' => 5000, 'points_lifetime_spent' => 0, 'points_expired' => 0, 'status' => 'active']);

        return compact('u', 'o', 'p');
    }

    private function grant(array $x, int $points, ?string $expires): RewardCompletedOrderGrant
    {
        return RewardCompletedOrderGrant::create(['uuid' => (string) Str::uuid(), 'user_id' => $x['u']->id, 'order_id' => $x['o']->id, 'accepted_quote_snapshot_id' => OrderPriceQuoteAllocationSnapshot::where('order_id', $x['o']->id)->value('id'), 'policy_version_id' => $x['p']->id, 'earning_event_key' => 'test:'.uniqid(), 'state' => 'available', 'points_awarded' => $points, 'points_remaining' => $points, 'points_redeemed' => 0, 'points_expired' => 0, 'points_reversed' => 0, 'eligible_amount_ore' => 10000, 'matures_at' => now()->subDay(), 'available_at' => now()->subDay(), 'expires_at' => $expires, 'policy_snapshot' => $x['p']->auditState(), 'eligibility_snapshot' => []]);
    }

    public function test_cap_multiple_fefo_partial_and_idempotent_retry(): void
    {
        $x = $this->setupTruth();
        $g1 = $this->grant($x, 150, now()->addDay()->toDateTimeString());
        $g2 = $this->grant($x, 500, now()->addDays(2)->toDateTimeString());
        $r = $this->service->reserve($x['o'], 250);
        $this->assertTrue($r['ok']);
        $this->assertSame(200, $r['redemption']->allocated_points);
        $this->assertSame(200, $r['redemption']->redemption_value_ore);
        $this->assertSame([150, 50], RewardPointRedemptionAllocation::orderBy('sequence')->pluck('points_allocated')->all());
        $this->assertSame(0, $g1->refresh()->points_remaining);
        $this->assertSame(450, $g2->refresh()->points_remaining);
        $again = $this->service->reserve($x['o'], 250);
        $this->assertFalse($again['created']);
        $this->assertSame($r['redemption']->id, $again['redemption']->id);
    }

    public function test_release_restores_exact_lots_and_is_idempotent(): void
    {
        $x = $this->setupTruth();
        $g1 = $this->grant($x, 150, now()->addDay()->toDateTimeString());
        $g2 = $this->grant($x, 100, now()->addDays(2)->toDateTimeString());
        $r = $this->service->reserve($x['o'], 200)['redemption'];
        $this->service->release($r);
        $this->service->release($r);
        $this->assertSame(150, $g1->refresh()->points_remaining);
        $this->assertSame(100, $g2->refresh()->points_remaining);
        $this->assertSame(5000, RewardLoyaltyBalance::where('user_id', $x['u']->id)->value('points_balance'));
        $this->assertSame(1, RewardPointLedger::where('entry_type', 'release')->count());
    }

    public function test_spend_finalizes_without_double_debit(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $r = $this->service->reserve($x['o'], 200)['redemption'];
        $this->service->spend($r);
        $this->service->spend($r);
        $b = RewardLoyaltyBalance::where('user_id', $x['u']->id)->first();
        $this->assertSame(4800, $b->points_balance);
        $this->assertSame(0, $b->points_pending);
        $this->assertSame(200, $b->points_lifetime_spent);
        $this->assertSame(1, RewardPointLedger::where('entry_type', 'spend')->count());
    }

    public function test_no_active_policy_fails_without_config_fallback(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 500, null);
        $x['p']->forceFill(['state' => 'retired', 'retired_at' => now()])->save();
        config(['rewards.loyalty_enabled' => true]);
        $r = $this->service->reserve($x['o'], 200);
        $this->assertFalse($r['ok']);
        $this->assertSame('no_active_policy', $r['reason']);
        $this->assertSame(5000, RewardLoyaltyBalance::where('user_id', $x['u']->id)->value('points_balance'));
    }

    public function test_divergent_retry_fails_closed_without_overwrite(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $first = $this->service->reserve($x['o'], 200);
        $retry = $this->service->reserve($x['o'], 300);
        $this->assertFalse($retry['ok']);
        $this->assertSame('reservation_request_conflict', $retry['reason']);
        $this->assertSame(200, $first['redemption']->refresh()->requested_points);
        $this->assertSame(1, RewardPointRedemptionAllocation::count());
    }

    public function test_expiry_with_reservation_then_release_does_not_resurrect_expired_points(): void
    {
        $x = $this->setupTruth();
        $grant = $this->grant($x, 500, now()->addMinute()->toDateTimeString());
        $redemption = $this->service->reserve($x['o'], 200)['redemption'];
        $this->travel(2)->minutes();
        $expiry = $this->app->make(RewardGrantLifecycleService::class)->expire($grant->id);
        $this->assertTrue($expiry['transitioned']);
        $this->assertSame(RewardCompletedOrderGrant::STATE_AVAILABLE, $grant->refresh()->state);
        $this->service->release($redemption);
        $balance = RewardLoyaltyBalance::where('user_id', $x['u']->id)->firstOrFail();
        $this->assertSame(4500, $balance->points_balance);
        $this->assertSame(0, $balance->points_pending);
        $this->assertSame(500, $balance->points_expired);
        $this->assertSame(RewardCompletedOrderGrant::STATE_EXPIRED, $grant->refresh()->state);
        $this->assertSame(500, $grant->points_expired);
        $this->assertSame(0, RewardPointLedger::where('entry_type', 'release')->value('points_delta'));
    }

    public function test_expiry_with_reservation_then_spend_finalizes_without_overdraw(): void
    {
        $x = $this->setupTruth();
        $grant = $this->grant($x, 500, now()->addMinute()->toDateTimeString());
        $redemption = $this->service->reserve($x['o'], 200)['redemption'];
        $this->travel(2)->minutes();
        $this->app->make(RewardGrantLifecycleService::class)->expire($grant->id);
        $this->service->spend($redemption);
        $balance = RewardLoyaltyBalance::where('user_id', $x['u']->id)->firstOrFail();
        $this->assertSame(4500, $balance->points_balance);
        $this->assertSame(0, $balance->points_pending);
        $this->assertSame(200, $balance->points_lifetime_spent);
        $this->assertSame(300, $balance->points_expired);
        $this->assertSame(RewardCompletedOrderGrant::STATE_EXPIRED, $grant->refresh()->state);
    }

    public function test_snapshot_checksum_tamper_fails_closed(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('PostgreSQL append-only trigger rejects snapshot tampering before checksum resolution.');
        }

        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_id', $x['o']->id)->firstOrFail();
        DB::table($snapshot->getTable())->where('id', $snapshot->id)->update(['checksum' => str_repeat('0', 64)]);
        $result = $this->service->reserve($x['o'], 200);
        $this->assertFalse($result['ok']);
        $this->assertSame('snapshot_checksum_invalid', $result['reason']);
        $this->assertSame(5000, RewardLoyaltyBalance::where('user_id', $x['u']->id)->value('points_balance'));
    }

    public function test_malformed_trusted_snapshot_truth_fails_closed(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('PostgreSQL append-only trigger rejects malformed snapshot writes before checksum resolution.');
        }

        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_id', $x['o']->id)->firstOrFail();
        DB::table($snapshot->getTable())->where('id', $snapshot->id)->update(['canonical_lines' => 'not-json']);
        $result = $this->service->reserve($x['o'], 200);
        $this->assertFalse($result['ok']);
        $this->assertSame('snapshot_checksum_invalid', $result['reason']);
    }

    public function test_config_mutation_cannot_change_frozen_database_policy_economics(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        config(['rewards.points_per_nok_redemption' => 1, 'rewards.maximum_redemption_percent' => 100]);
        $result = $this->service->reserve($x['o'], 250);
        $this->assertSame(200, $result['redemption']->allocated_points);
        $this->assertSame(200, $result['redemption']->redemption_value_ore);
    }

    public function test_reserve_has_no_caller_amount_parameter_and_preserves_order_quote_payment_snapshot(): void
    {
        $method = new \ReflectionMethod(RewardGrantRedemptionService::class, 'reserve');
        $this->assertSame(['order', 'requestedPoints'], array_map(fn ($p) => $p->getName(), $method->getParameters()));
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $quote = $x['o']->latestPriceQuote();
        $snapshot = OrderPriceQuoteAllocationSnapshot::where('order_id', $x['o']->id)->firstOrFail();
        $before = [$x['o']->fresh()->getRawOriginal(), $quote->fresh()->getRawOriginal(), $snapshot->fresh()->getRawOriginal()];
        $this->service->reserve($x['o'], 200);
        $after = [$x['o']->fresh()->getRawOriginal(), $quote->fresh()->getRawOriginal(), $snapshot->fresh()->getRawOriginal()];
        $this->assertSame($before, $after);
    }

    public function test_allocation_model_rejects_update_and_delete(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $this->service->reserve($x['o'], 200);
        $allocation = RewardPointRedemptionAllocation::firstOrFail();
        try {
            $allocation->update(['points_allocated' => 100]);
            $this->fail('update must be rejected');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }try {
            $allocation->delete();
            $this->fail('delete must be rejected');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
    }

    public function test_spent_allocation_does_not_block_due_grant_terminalization(): void
    {
        $x = $this->setupTruth();
        $grant = $this->grant($x, 200, now()->addMinute()->toDateTimeString());
        $redemption = $this->service->reserve($x['o'], 200)['redemption'];
        $this->service->spend($redemption);
        $this->travel(2)->minutes();
        $result = $this->app->make(RewardGrantLifecycleService::class)->expire($grant->id);
        $this->assertTrue($result['transitioned']);
        $this->assertSame(RewardCompletedOrderGrant::STATE_EXPIRED, $grant->refresh()->state);
        $this->assertNotNull($grant->expired_at);
    }

    public function test_active_reserved_allocation_prevents_empty_due_grant_terminalization(): void
    {
        $x = $this->setupTruth();
        $grant = $this->grant($x, 200, now()->addMinute()->toDateTimeString());
        $this->service->reserve($x['o'], 200);
        $this->travel(2)->minutes();
        $result = $this->app->make(RewardGrantLifecycleService::class)->expire($grant->id);
        $this->assertFalse($result['transitioned']);
        $this->assertSame('reservation_pending', $result['reason']);
        $this->assertSame(RewardCompletedOrderGrant::STATE_AVAILABLE, $grant->refresh()->state);
    }

    public function test_terminal_reservation_retry_fails_closed(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 400, now()->addDay()->toDateTimeString());
        $redemption = $this->service->reserve($x['o'], 200)['redemption'];
        $this->service->release($redemption);
        $retry = $this->service->reserve($x['o'], 200);
        $this->assertFalse($retry['ok']);
        $this->assertSame('reservation_released', $retry['reason']);
    }

    public function test_redemption_origin_is_immutable_and_allocation_aggregate_is_verified(): void
    {
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $redemption = $this->service->reserve($x['o'], 200)['redemption'];
        $this->expectException(\LogicException::class);
        $redemption->update(['allocated_points' => 100]);
    }

    public function test_raw_allocation_tamper_is_rejected_on_sqlite_too(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite parity test.');
        }
        $x = $this->setupTruth();
        $this->grant($x, 500, now()->addDay()->toDateTimeString());
        $this->service->reserve($x['o'], 200);
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('reward_point_redemption_allocations')->update(['points_allocated' => 0]);
    }
}
