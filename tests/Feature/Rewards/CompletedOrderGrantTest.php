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
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Rewards\CompletedOrderEarningEligibilityService;
use App\Services\Rewards\CompletedOrderGrantService;
use App\Services\Rewards\RewardGrantLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Rewards Phase 2B1: one pending completed-order earning grant from trusted
 * order-completion truth.
 *
 * Covers: first pending grant, exact formula, floor NOK, completion bonus,
 * zero eligible + bonus, minimum threshold, all fail-closed reasons, idempotent
 * retry, policy-change retry, snapshots persisted, no balance/ledger/order/quote
 * payment mutation. Real PostgreSQL concurrency is covered separately.
 */
final class CompletedOrderGrantTest extends TestCase
{
    use RefreshDatabase;

    private ManualQuoteService $quoteService;
    private CompletedOrderGrantService $grantService;
    private CompletedOrderEarningEligibilityService $eligibility;

    protected function setUp(): void
    {
        parent::setUp();
        $this->quoteService = $this->app->make(ManualQuoteService::class);
        $this->grantService = $this->app->make(CompletedOrderGrantService::class);
        $this->eligibility = $this->app->make(CompletedOrderEarningEligibilityService::class);
        Config::set('reward_benefits.activation_enabled', true);
    }

    // --- scenario helpers (mirror ManualQuoteAcceptanceSnapshotTest) ----------

    private function scenario(): ServiceScenario
    {
        return ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.snapshot'],
            ['slug' => 'test-snapshot', 'title' => 'Test Snapshot', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
    }

    private function makeOrder(User $user, string $status = 'submitted', int $ore = 0): Order
    {
        return Order::create([
            'order_number' => 'ORD-' . \Illuminate\Support\Str::random(10),
            'customer_id' => $user->id,
            'service_scenario_id' => $this->scenario()->id,
            'service_scenario_key' => $this->scenario()->scenario_key,
            'customer_name' => 'Guest',
            'customer_email' => 'guest@example.test',
            'status' => $status,
            'payment_status' => 'not_required',
            'currency' => 'NOK',
            'source' => 'public_manual_quote',
            'locale' => 'en',
            'metadata' => ['intake' => ['quote_type' => true]],
        ]);
    }

    private function bikubeLine(int $ore, string $code = 'svc_1', bool $eligible = true): array
    {
        return [
            'code' => $code,
            'label' => 'BiKuBe service fee',
            'category' => 'service_fee',
            'amount_ore' => $ore,
            'revenue_owner' => 'bikube',
            'rewards_eligible' => $eligible,
            'refundable' => false,
            'source' => 'manual_quote_preparation',
            'calculation_version' => 'v1',
            'metadata' => [],
        ];
    }

    /**
     * Build a completed order with a trusted accepted-allocation snapshot of the
     * given eligible amount, an accepted final completion proof, and (unless
     * $skipPolicy) an active earning-enabled policy.
     */
    private function completedOrderWithProof(int $eligibleOre, bool $policy = true, array $rules = [], bool $eligible = true): array
    {
        $customer = User::factory()->create();
        $order = $this->makeOrder($customer, 'submitted', $eligibleOre);

        // A line that is rewards-eligible (sums to eligibleOre) or explicitly
        // excluded (so the trusted eligible amount becomes 0).
        $lineOre = $eligible ? max(1, $eligibleOre) : 1000;
        $quote = $this->quoteService->prepare($order, $customer, [
            'subtotal' => number_format($lineOre / 100, 2, '.', ''),
            'fees_total' => '0',
            'tax_total' => '0',
            'total' => number_format($lineOre / 100, 2, '.', ''),
            'currency' => 'NOK',
            'canonical_lines' => [$this->bikubeLine($lineOre, 'svc_1', $eligible)],
        ]);
        $this->quoteService->accept($order, $customer);

        $order->update(['status' => 'completed', 'completed_at' => now()]);

        OrderCompletionProof::create([
            'order_id' => $order->id,
            'proof_type' => 'text',
            'status' => 'accepted',
            'accepted_at' => now(),
            'reviewed_by_customer_id' => $customer->id,
            'worker_id' => User::factory()->create()->id,
        ]);

        $policyModel = null;
        if ($policy) {
            $policyModel = RewardProgramPolicyVersion::create([
                'version' => 1,
                'state' => 'draft',
                'effective_from' => now()->subMinute(),
                'creation_reason' => 'test policy',
                'created_by' => User::factory()->create()->id,
                'rules' => array_merge([
                    'program_enabled' => true,
                    'earning_enabled' => true,
                    'points_per_nok' => 10,
                    'points_per_completed_order' => 5,
                    'minimum_order_ore' => 0,
                    'pending_days' => 7,
                    'expiry_days' => 365,
                ], $rules),
            ]);
            $this->activatePolicy($policyModel);
        }

        return ['order' => $order, 'customer' => $customer, 'policy' => $policyModel];
    }

    /**
     * Mirror RewardProgramPolicyService::activate without the owner-role gate,
     * which is out of scope for the grant test. Sets the only state the grant
     * service requires: state='active' + effective_from.
     */
    private function activatePolicy(RewardProgramPolicyVersion $policy): void
    {
        $policy->forceFill([
            'state' => 'active',
            'activated_by' => User::factory()->create()->id,
            'activated_at' => now(),
            'effective_from' => $policy->effective_from ?? now(),
            'activation_reason' => 'test activation',
        ])->save();
    }

    private function acceptedProof(Order $order): ?OrderCompletionProof
    {
        return $order->completionProofs()->where('proof_type', 'text')->where('status', 'accepted')->latest('accepted_at')->first();
    }

    // --- formula -------------------------------------------------------------

    public function test_exact_formula_1099_ore_yields_105_points(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);

        $result = $this->grantService->createPendingGrant($order);

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['created']);
        $grant = $result['grant'];
        $this->assertSame(105, $grant->points_awarded); // floor(1099/100)=10 *10 +5
        $this->assertSame(105, $grant->points_remaining);
        $this->assertSame(1099, $grant->eligible_amount_ore);
        $this->assertSame('pending', $grant->state);
        $this->assertSame(RewardCompletedOrderGrant::earningEventKey($order->id), $grant->earning_event_key);
    }

    public function test_floor_nok_uses_integer_division(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $this->assertSame(10, intdiv(1099, 100)); // 10 NOK, not 11
        $result = $this->grantService->createPendingGrant($order);
        $this->assertSame(105, $result['grant']->points_awarded);
    }

    public function test_completion_bonus_only(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(0, true, [], false); // zero eligible
        $result = $this->grantService->createPendingGrant($order);
        $this->assertTrue($result['ok']);
        $this->assertSame(5, $result['grant']->points_awarded); // 0*10 + 5
        $this->assertSame(0, $result['grant']->eligible_amount_ore);
    }

    public function test_minimum_threshold_blocks_below_minimum(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099, true, ['minimum_order_ore' => 2000]);

        $result = $this->grantService->createPendingGrant($order);

        $this->assertFalse($result['ok']);
        $this->assertSame('below_minimum_order', $result['reason']);
        $this->assertSame(0, RewardCompletedOrderGrant::where('order_id', $order->id)->count());
    }

    // --- snapshots persisted -------------------------------------------------

    public function test_policy_and_eligibility_snapshots_persisted(): void
    {
        ['order' => $order, 'policy' => $policy] = $this->completedOrderWithProof(1099);
        $result = $this->grantService->createPendingGrant($order);
        $grant = $result['grant'];

        $this->assertIsArray($grant->policy_snapshot);
        $this->assertSame($policy->id, $grant->policy_snapshot['id'] ?? null);
        $this->assertIsArray($grant->eligibility_snapshot);
        $this->assertSame($order->id, $grant->eligibility_snapshot['order_id']);
        $this->assertSame(1099, $grant->eligibility_snapshot['eligible_amount_ore']);
    }

    // --- fail-closed ---------------------------------------------------------

    public function test_no_active_policy(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099, false);
        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('no_active_policy', $result['reason']);
    }

    public function test_program_disabled(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099, true, ['program_enabled' => false]);
        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('program_disabled', $result['reason']);
    }

    public function test_earning_disabled(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099, true, ['earning_enabled' => false]);
        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('earning_disabled', $result['reason']);
    }

    public function test_order_not_completed(): void
    {
        $customer = User::factory()->create();
        $order = $this->makeOrder($customer, 'submitted', 1099);
        $this->quoteService->prepare($order, $customer, [
            'subtotal' => '10.99', 'fees_total' => '0', 'tax_total' => '0', 'total' => '10.99',
            'currency' => 'NOK', 'canonical_lines' => [$this->bikubeLine(1099)],
        ]);
        $this->quoteService->accept($order, $customer); // still 'submitted', not completed

        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('order_not_completed', $result['reason']);
    }

    public function test_completion_proof_not_accepted(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        // Remove the accepted proof; no proof at all.
        $order->completionProofs()->delete();

        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('completion_proof_not_accepted', $result['reason']);
    }

    public function test_completion_disputed(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $proof = $this->acceptedProof($order);
        $proof->update(['status' => 'disputed', 'disputed_at' => now()]);

        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('completion_disputed', $result['reason']);
    }

    public function test_trusted_snapshot_missing(): void
    {
        $customer = User::factory()->create();
        $order = $this->makeOrder($customer, 'completed', 1099);
        $order->update(['completed_at' => now()]);
        OrderCompletionProof::create([
            'order_id' => $order->id, 'proof_type' => 'text', 'status' => 'accepted',
            'accepted_at' => now(), 'reviewed_by_customer_id' => $customer->id,
            'worker_id' => User::factory()->create()->id,
        ]);
        $policy = RewardProgramPolicyVersion::create([
            'version' => 1, 'state' => 'draft', 'effective_from' => now()->subMinute(),
            'creation_reason' => 'test policy',
            'created_by' => User::factory()->create()->id,
            'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'points_per_nok' => 10, 'points_per_completed_order' => 5, 'minimum_order_ore' => 0, 'pending_days' => 7, 'expiry_days' => 365],
        ]);
        $this->activatePolicy($policy);
        // No quote / no snapshot created.

        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('trusted_snapshot_missing', $result['reason']);
    }

    public function test_zero_calculated_points_when_policy_has_no_rates(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099, true, [
            'points_per_nok' => 0, 'points_per_completed_order' => 0,
        ]);
        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('zero_points', $result['reason']);
    }

    public function test_tampered_snapshot_fails_closed(): void
    {
        // On PostgreSQL the snapshot table is append-only (trigger forbids
        // UPDATE/DELETE), so tampering is physically impossible there — the
        // DB-level immutability IS the protection. The checksum-invalid path is
        // proven here on SQLite where the tamper can be applied.
        if (\Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('Snapshot is append-only on PostgreSQL; tamper not possible by design.');
        }
        ['order' => $order] = $this->completedOrderWithProof(1099);

        // Tamper the persisted snapshot so the trusted resolver's checksum
        // rebuild diverges. The grant must NOT be created. Bypass the snapshot
        // model's immutable-update guard via a direct DB update.
        $snapshotId = \App\Models\OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $order->latestPriceQuote()->id)->first()->id;
        \Illuminate\Support\Facades\DB::table('order_price_quote_allocation_snapshots')
            ->where('id', $snapshotId)
            ->update(['canonical_lines' => json_encode([['code' => 'svc_1', 'amount_ore' => 1100, 'category' => 'service_fee', 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'manual_quote_preparation', 'calculation_version' => 'v1', 'metadata' => [], 'label' => 'x']])]);

        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('snapshot_checksum_invalid', $result['reason']);
        $this->assertSame(0, RewardCompletedOrderGrant::where('order_id', $order->id)->count());
    }

    // --- idempotency ---------------------------------------------------------

    public function test_idempotent_retry_returns_same_grant(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $first = $this->grantService->createPendingGrant($order);
        $second = $this->grantService->createPendingGrant($order);

        $this->assertTrue($first['created']);
        $this->assertSame('already_recorded', $second['reason']);
        $this->assertFalse($second['created']);
        $this->assertSame($first['grant']->id, $second['grant']->id);
        $this->assertSame(1, RewardCompletedOrderGrant::where('order_id', $order->id)->count());
    }

    public function test_policy_change_after_award_does_not_create_another_grant(): void
    {
        ['order' => $order, 'policy' => $policy] = $this->completedOrderWithProof(1099);
        $first = $this->grantService->createPendingGrant($order);
        $this->assertSame(105, $first['grant']->points_awarded);

        // Operator changes the active policy points AFTER the award.
        $policy->forceFill(['state' => 'retired', 'retired_by' => User::factory()->create()->id, 'retired_at' => now(), 'retirement_reason' => 'test change'])->save();
        $policy2 = RewardProgramPolicyVersion::create([
            'version' => 2, 'state' => 'draft', 'effective_from' => now(),
            'creation_reason' => 'test policy v2',
            'created_by' => User::factory()->create()->id,
            'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'points_per_nok' => 99, 'points_per_completed_order' => 50, 'minimum_order_ore' => 0, 'pending_days' => 7, 'expiry_days' => 365],
        ]);
        $this->activatePolicy($policy2);

        $retry = $this->grantService->createPendingGrant($order);
        $this->assertFalse($retry['created']);
        $this->assertSame($first['grant']->id, $retry['grant']->id);
        $this->assertSame(105, $retry['grant']->points_awarded); // unchanged
        $this->assertSame(1, RewardCompletedOrderGrant::where('order_id', $order->id)->count());
    }

    public function test_one_grant_per_order_even_with_divergent_points(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $first = $this->grantService->createPendingGrant($order);
        $this->assertTrue($first['ok']);

        // A second call cannot overwrite/diverge: the unique event key keeps the
        // original grant. (The service always re-resolves truth, but the persisted
        // grant is immutable at creation, so the original points stand.)
        $retry = $this->grantService->createPendingGrant($order);
        $this->assertFalse($retry['created']);
        $this->assertSame(105, $retry['grant']->points_awarded);
    }

    // --- no mutation of protected tables ------------------------------------

    public function test_no_balance_or_ledger_or_order_quote_payment_mutation(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);

        $balanceBefore = RewardLoyaltyBalance::count();
        $ledgerBefore = RewardPointLedger::count();
        $orderStatusBefore = $order->refresh()->status->value;
        $paymentBefore = $order->refresh()->payment_status->value;
        $quoteBefore = $order->latestPriceQuote()->status;

        $this->grantService->createPendingGrant($order);

        $this->assertSame($balanceBefore, RewardLoyaltyBalance::count());
        $this->assertSame($ledgerBefore, RewardPointLedger::count());
        $this->assertSame($orderStatusBefore, $order->refresh()->status->value);
        $this->assertSame($paymentBefore, $order->refresh()->payment_status->value);
        $this->assertSame($quoteBefore, $order->latestPriceQuote()->status);
        $this->assertSame(0, RewardLoyaltyBalance::where('user_id', $order->customer_id)->count());
    }

    // --- eligibility service direct -----------------------------------------

    public function test_eligibility_calculates_points_independently(): void
    {
        $rules = ['program_enabled' => true, 'earning_enabled' => true, 'points_per_nok' => 10, 'points_per_completed_order' => 5, 'minimum_order_ore' => 0];
        $this->assertSame(105, $this->eligibility->calculatePoints(1099, $rules));
        $this->assertSame(5, $this->eligibility->calculatePoints(0, $rules));
        $this->assertSame(0, $this->eligibility->calculatePoints(0, ['points_per_nok' => 0, 'points_per_completed_order' => 0, 'minimum_order_ore' => 0]));
    }

    // --- active policy resolution (task 3) ----------------------------------

    public function test_active_policy_resolution_only_via_resolver(): void
    {
        // No policies -> ignored.
        $this->assertSame('no_active_policy', $this->grantService->createPendingGrant($this->completedOrderWithProof(1099, false)['order'])['reason']);

        // Draft policy is ignored (not active).
        $draft = RewardProgramPolicyVersion::create([
            'version' => 1, 'state' => 'draft', 'effective_from' => now()->subMinute(),
            'created_by' => User::factory()->create()->id, 'creation_reason' => 'draft',
            'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'points_per_nok' => 10, 'points_per_completed_order' => 5, 'minimum_order_ore' => 0, 'pending_days' => 7, 'expiry_days' => 365],
        ]);
        $orderDraft = $this->completedOrderWithProof(1099, false)['order'];
        $this->assertSame('no_active_policy', $this->grantService->createPendingGrant($orderDraft)['reason']);

        // Approved-but-inactive policy is ignored.
        $approved = RewardProgramPolicyVersion::create([
            'version' => 2, 'state' => 'draft', 'effective_from' => now()->subMinute(),
            'created_by' => User::factory()->create()->id, 'creation_reason' => 'approved',
            'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'points_per_nok' => 10, 'points_per_completed_order' => 5, 'minimum_order_ore' => 0, 'pending_days' => 7, 'expiry_days' => 365],
        ]);
        $approved->forceFill(['state' => 'approved', 'approved_by' => User::factory()->create()->id, 'approved_at' => now(), 'approval_reason' => 't'])->save();
        $orderApproved = $this->completedOrderWithProof(1099, false)['order'];
        $this->assertSame('no_active_policy', $this->grantService->createPendingGrant($orderApproved)['reason']);

        // Effective active policy is selected by the resolver.
        $active = RewardProgramPolicyVersion::create([
            'version' => 3, 'state' => 'draft', 'effective_from' => now()->subMinute(),
            'created_by' => User::factory()->create()->id, 'creation_reason' => 'active',
            'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'points_per_nok' => 10, 'points_per_completed_order' => 5, 'minimum_order_ore' => 0, 'pending_days' => 7, 'expiry_days' => 365],
        ]);
        $active->forceFill(['state' => 'active', 'activated_by' => User::factory()->create()->id, 'activated_at' => now(), 'effective_from' => $active->effective_from ?? now(), 'activation_reason' => 't'])->save();
        $orderActive = $this->completedOrderWithProof(1099, false)['order'];
        $result = $this->grantService->createPendingGrant($orderActive);
        $this->assertTrue($result['ok'], 'Effective active policy must be selected via resolver.');
        $this->assertSame($active->id, $result['grant']->policy_version_id);
    }

    // --- grant origin immutability (task 1) ----------------------------------

    public function test_grant_origin_fields_are_immutable(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $result = $this->grantService->createPendingGrant($order);
        $grant = $result['grant'];

        $originChanges = [
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $grant->user_id + 1,
            'order_id' => $grant->order_id + 1,
            'accepted_quote_snapshot_id' => $grant->accepted_quote_snapshot_id + 1,
            'policy_version_id' => $grant->policy_version_id + 1,
            'earning_event_key' => 'completed-order:999999',
            'points_awarded' => $grant->points_awarded + 1,
            'eligible_amount_ore' => $grant->eligible_amount_ore + 1,
            'policy_snapshot' => ['tampered' => true],
            'eligibility_snapshot' => ['tampered' => true],
        ];

        foreach ($originChanges as $field => $value) {
            $clone = clone $grant;
            $clone->{$field} = $value;
            try {
                $clone->save();
                $this->fail("Origin field [$field] should be immutable but an update succeeded.");
            } catch (\App\Services\Finance\SnapshotDomainException $e) {
                $this->assertSame('grant_origin_immutable', $e->reasonCode);
            }
        }
    }

    public function test_grant_lifecycle_fields_remain_updateable(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $result = $this->grantService->createPendingGrant($order);
        $grant = $result['grant']->fresh();

        // A future lifecycle service may transition state and adjust counters.
        // The origin guard must NOT block these. We exercise the guard path by
        // applying a permissible lifecycle change and confirming it persists.
        $grant->state = RewardCompletedOrderGrant::STATE_HELD;
        $grant->held_at = now();
        $grant->points_remaining = $grant->points_awarded; // unchanged sum, valid transition
        $grant->save();

        $reloaded = RewardCompletedOrderGrant::find($grant->id);
        $this->assertSame(RewardCompletedOrderGrant::STATE_HELD, $reloaded->state);
        $this->assertNotNull($reloaded->held_at);
    }

    public function test_lot_invariant_rejected_by_postgres_when_broken(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Lot-invariant CHECK is enforced only on PostgreSQL.');
        }
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $result = $this->grantService->createPendingGrant($order);
        $grant = $result['grant'];

        // Break the lot invariant directly via SQL (bypass the model guard that
        // only protects origin fields; the DB CHECK must still reject it).
        $threw = false;
        try {
            \Illuminate\Support\Facades\DB::statement(
                'UPDATE reward_completed_order_grants SET points_redeemed = points_awarded + 5 WHERE id = ?',
                [$grant->id]
            );
        } catch (\Illuminate\Database\QueryException $e) {
            $threw = true;
        }
        $this->assertTrue($threw, 'PostgreSQL lot-invariant CHECK must reject a broken lot.');
    }

    // --- PostgreSQL snapshot append-only trigger (task 4) --------------------

    public function test_snapshot_tamper_is_rejected_by_append_only_trigger(): void
    {
        if (\Illuminate\Support\Facades\DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Append-only trigger exists only on PostgreSQL.');
        }
        ['order' => $order] = $this->completedOrderWithProof(1099);
        $snapshotId = \App\Models\OrderPriceQuoteAllocationSnapshot::where('order_price_quote_id', $order->latestPriceQuote()->id)->first()->id;

        // A direct UPDATE must be rejected by the snapshot append-only trigger.
        $threw = false;
        try {
            \Illuminate\Support\Facades\DB::statement(
                'UPDATE order_price_quote_allocation_snapshots SET canonical_lines = ?::jsonb WHERE id = ?',
                [json_encode([['code' => 'svc_1', 'amount_ore' => 1100, 'category' => 'service_fee', 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'manual_quote_preparation', 'calculation_version' => 'v1', 'metadata' => [], 'label' => 'x']]), $snapshotId]
            );
        } catch (\Illuminate\Database\QueryException $e) {
            $threw = true;
        }
        $this->assertTrue($threw, 'Append-only trigger must reject direct snapshot UPDATE.');
    }
    public function test_grant_dates_come_from_policy_snapshot(): void
    {
        $createdAt = now()->startOfSecond();
        \Illuminate\Support\Facades\Date::setTestNow($createdAt);
        ['order' => $order] = $this->completedOrderWithProof(1099, true, ['pending_days' => 3, 'expiry_days' => 30]);
        $grant = $this->grantService->createPendingGrant($order)['grant'];
        $this->assertTrue($grant->created_at->equalTo($createdAt));
        $this->assertTrue($grant->matures_at->equalTo($createdAt->copy()->addDays(3)));
        $this->assertTrue($grant->expires_at->equalTo($createdAt->copy()->addDays(30)));
    }

    public function test_grant_creation_fails_closed_for_invalid_date_rule(): void
    {
        ['order' => $order] = $this->completedOrderWithProof(1099, true, ['pending_days' => '7']);
        $result = $this->grantService->createPendingGrant($order);
        $this->assertFalse($result['ok']);
        $this->assertSame('invalid_policy_snapshot_rules', $result['reason']);
    }

    public function test_maturity_and_expiry_are_idempotent_and_do_not_use_points_pending(): void
    {
        $base = now()->startOfSecond(); \Illuminate\Support\Facades\Date::setTestNow($base);
        ['order' => $order, 'customer' => $customer] = $this->completedOrderWithProof(1099, true, ['pending_days' => 1, 'expiry_days' => 2]);
        $grant = $this->grantService->createPendingGrant($order)['grant'];
        $balance = RewardLoyaltyBalance::create(['user_id' => $customer->id, 'points_pending' => 17]);
        $service = $this->app->make(RewardGrantLifecycleService::class);
        \Illuminate\Support\Facades\Date::setTestNow($base->copy()->addDay());
        $this->assertTrue($service->mature($grant->id)['transitioned']);
        $this->assertFalse($service->mature($grant->id)['transitioned']);
        $grant->refresh(); $balance->refresh();
        $this->assertSame('available', $grant->state); $this->assertSame(105, $balance->points_balance);
        $this->assertSame(105, $balance->points_lifetime_earned); $this->assertSame(17, $balance->points_pending);
        $this->assertNotNull($grant->maturity_ledger_id);
        $this->assertSame(1, RewardPointLedger::where('idempotency_key', 'completed-order-grant:'.$grant->id.':mature')->count());
        \Illuminate\Support\Facades\Date::setTestNow($base->copy()->addDays(2));
        $this->assertTrue($service->expire($grant->id)['transitioned']);
        $this->assertFalse($service->expire($grant->id)['transitioned']);
        $grant->refresh(); $balance->refresh();
        $this->assertSame('expired', $grant->state); $this->assertSame(0, $grant->points_remaining);
        $this->assertSame(105, $grant->points_expired); $this->assertSame(0, $balance->points_balance);
        $this->assertSame(105, $balance->points_expired); $this->assertNotNull($grant->terminal_ledger_id);
        $this->assertSame($grant->points_awarded, $grant->points_remaining + $grant->points_redeemed + $grant->points_expired + $grant->points_reversed);
    }

    public function test_not_due_is_noop_and_expiry_debits_only_remaining_lot(): void
    {
        $base = now()->startOfSecond(); \Illuminate\Support\Facades\Date::setTestNow($base);
        ['order' => $order, 'customer' => $customer] = $this->completedOrderWithProof(1099, true, ['pending_days' => 1, 'expiry_days' => 2]);
        $grant = $this->grantService->createPendingGrant($order)['grant'];
        $service = $this->app->make(RewardGrantLifecycleService::class);
        $this->assertFalse($service->mature($grant->id)['transitioned']);
        \Illuminate\Support\Facades\Date::setTestNow($base->copy()->addDay()); $service->mature($grant->id);
        RewardCompletedOrderGrant::whereKey($grant->id)->update(['points_remaining' => 40, 'points_redeemed' => 65]);
        RewardLoyaltyBalance::where('user_id', $customer->id)->increment('points_balance', 20);
        \Illuminate\Support\Facades\Date::setTestNow($base->copy()->addDays(2)); $service->expire($grant->id);
        $grant->refresh(); $balance = RewardLoyaltyBalance::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame(85, $balance->points_balance); $this->assertSame(40, $balance->points_expired);
        $this->assertSame(-40, $grant->terminalLedger->points_delta);
    }

    public function test_reward_ledger_rows_are_immutable(): void
    {
        $ledger = RewardPointLedger::create(['user_id' => User::factory()->create()->id, 'entry_type' => 'earn', 'points_delta' => 1, 'balance_after' => 1, 'idempotency_key' => 'immutable-test']);
        $this->expectException(\LogicException::class);
        $ledger->reason = 'tampered';
        $ledger->save();
    }

}
