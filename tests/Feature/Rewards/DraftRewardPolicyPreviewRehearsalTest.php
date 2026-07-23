<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\Order;
use App\Models\OrderCompletionProof;
use App\Models\RewardPilotParticipant;
use App\Models\RewardProgramPolicyVersion;
use App\Models\RewardProgramSafetyState;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use App\Services\Rewards\CompletedOrderEarningEligibilityService;
use App\Services\Rewards\DraftRewardPolicyPreviewEvaluator;
use App\Services\Rewards\RewardProgramPolicyResolver;
use App\Services\Rewards\RewardSafetyContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Fixtures exist only here and RefreshDatabase confines them to the isolated test DB. */
final class DraftRewardPolicyPreviewRehearsalTest extends TestCase
{
    use RefreshDatabase;

    private const PROTECTED_TABLES = [
        'reward_completed_order_grants', 'reward_point_ledger', 'reward_loyalty_balances',
        'reward_point_redemptions', 'reward_point_redemption_allocations', 'reward_grant_reversals',
        'reward_program_monthly_budgets', 'reward_user_monthly_earning_counters', 'reward_safety_events',
    ];

    public function test_disabled_conservative_draft_rehearsal_uses_accepted_truth_and_writes_nothing(): void
    {
        [$draft, $order, $state] = $this->acceptedRehearsalFixture();
        $before = $this->counts();

        $preview = app(DraftRewardPolicyPreviewEvaluator::class)->evaluate($draft, $order, $state, true);

        self::assertFalse($preview['would_earn']);
        self::assertContains($preview['blocked_reason'], ['kill_switch_engaged', 'cohort_blocked', 'budget_blocked', 'per_user_cap_exceeded']);
        self::assertSame(105, $preview['calculated_points']);
        self::assertFalse($preview['kill_switch_decision']['allowed']);
        self::assertTrue($preview['cohort_decision']['allowed']);
        self::assertTrue($preview['budget_decision']['allowed']);
        self::assertTrue($preview['per_user_cap_decision']['allowed']);
        self::assertSame($draft->id, $preview['provenance']['policy_version_id']);
        self::assertNotNull($preview['provenance']['completion_proof_id']);
        self::assertNotNull($preview['provenance']['accepted_quote_id']);
        self::assertNotNull($preview['provenance']['allocation_snapshot_id']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $preview['provenance']['allocation_snapshot_checksum']);
        self::assertSame($before, $this->counts());
        self::assertSame(['source' => 'legacy_config', 'policy' => null], app(RewardProgramPolicyResolver::class)->resolve());
        self::assertSame('no_active_policy', app(CompletedOrderEarningEligibilityService::class)->resolve($order)['reason']);
        self::assertSame('draft', $draft->fresh()->state);
    }

    public function test_operational_completed_without_customer_acceptance_is_blocked_and_writes_nothing(): void
    {
        [$draft, $order, $state] = $this->acceptedRehearsalFixture();
        $order->completionProofs()->delete();
        OrderCompletionProof::create([
            'order_id' => $order->id, 'proof_type' => 'text', 'status' => 'pending',
            'worker_id' => User::factory()->create()->id,
        ]);
        $before = $this->counts();

        $preview = app(DraftRewardPolicyPreviewEvaluator::class)->evaluate($draft, $order, $state, true);

        self::assertFalse($preview['would_earn']);
        self::assertSame('customer_final_proof_not_accepted', $preview['blocked_reason']);
        self::assertSame(0, $preview['calculated_points']);
        self::assertSame($before, $this->counts());
    }

    private function acceptedRehearsalFixture(): array
    {
        $customer = User::factory()->create();
        $scenario = ServiceScenario::firstOrCreate(
            ['scenario_key' => 'test.draft-preview'],
            ['slug' => 'test-draft-preview', 'title' => 'Draft preview', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active'],
        );
        $order = Order::create([
            'order_number' => 'PREVIEW-'.Str::random(10), 'customer_id' => $customer->id,
            'service_scenario_id' => $scenario->id, 'service_scenario_key' => $scenario->scenario_key,
            'customer_name' => 'Preview Customer', 'customer_email' => 'preview@example.test',
            'status' => 'submitted', 'payment_status' => 'not_required', 'currency' => 'NOK',
            'source' => 'public_manual_quote', 'locale' => 'en', 'metadata' => ['intake' => ['quote_type' => true]],
        ]);
        $quotes = app(ManualQuoteService::class);
        $quotes->prepare($order, $customer, [
            'subtotal' => '10.99', 'fees_total' => '0', 'tax_total' => '0', 'total' => '10.99', 'currency' => 'NOK',
            'canonical_lines' => [[
                'code' => 'svc_preview', 'label' => 'BiKuBe service fee', 'category' => 'service_fee',
                'amount_ore' => 1099, 'revenue_owner' => 'bikube', 'rewards_eligible' => true,
                'refundable' => false, 'source' => 'manual_quote_preparation', 'calculation_version' => 'v1', 'metadata' => [],
            ]],
        ]);
        $quotes->accept($order, $customer);
        $order->update(['status' => 'completed', 'completed_at' => now()]);
        OrderCompletionProof::create([
            'order_id' => $order->id, 'proof_type' => 'text', 'status' => 'accepted', 'accepted_at' => now(),
            'reviewed_by_customer_id' => $customer->id, 'worker_id' => User::factory()->create()->id,
        ]);

        $draft = RewardProgramPolicyVersion::create([
            'version' => 991, 'creation_reason' => 'Conservative disabled rehearsal only',
            'created_by' => User::factory()->create()->id, 'rules' => $this->conservativeRules(),
        ]);
        // state is not in $fillable; set it the same approved way RewardProgramPolicyService::createDraft() does.
        $draft->forceFill(['state' => 'draft'])->save();
        $checksum = app(RewardSafetyContract::class)->checksum($draft->rules);
        $state = RewardProgramSafetyState::create([
            'policy_version_id' => $draft->id, 'contract_checksum' => $checksum,
            'kill_switch_engaged' => true, 'generation' => 1, 'reason_code' => 'conservative_default',
            'changed_by' => $draft->created_by, 'changed_at' => now(),
        ]);
        RewardPilotParticipant::create([
            'policy_version_id' => $draft->id, 'user_id' => $customer->id, 'state' => 'approved',
            'approved_by' => $draft->created_by, 'approved_at' => now(),
        ]);
        return [$draft, $order->fresh(), $state];
    }

    private function conservativeRules(): array
    {
        return [
            'program_enabled' => true, 'earning_enabled' => true, 'redemption_enabled' => false, 'referrals_enabled' => false,
            'points_per_nok' => 10, 'points_per_completed_order' => 5, 'minimum_order_ore' => 0,
            'pending_days' => 14, 'expiry_days' => 365, 'expiring_window_days' => 30,
            'points_per_nok_redemption' => 200, 'maximum_redemption_percent' => 10,
            'earning_reversal_mode' => 'block', 'max_reward_debt_points' => 0, 'block_redemption_while_in_debt' => true,
            'program_budget_monthly_ore' => 100000,
            'safety' => [
                'budget_timezone' => 'Europe/Oslo', 'budget_liability_rounding' => 'ceil',
                'per_user_monthly_earning_cap_points' => 1000, 'pilot_cohort_enforced' => true,
                'pilot_participant_limit' => 10, 'initial_kill_switch_engaged' => true,
                'reversal_releases_budget' => false, 'reversal_releases_user_cap' => false,
                'kill_switch' => [
                    'new_earnings' => 'block', 'pending_maturity' => 'block', 'new_redemption_reservations' => 'block',
                    'reserved_redemption_release' => 'allow', 'reserved_redemption_spend' => 'allow',
                    'reversal_accounting' => 'allow', 'expiry_accounting' => 'allow',
                ],
            ],
            'referrals' => [
                'referrer_points' => 0, 'referred_customer_points' => 0, 'qualification_order_count' => 1,
                'minimum_qualifying_order_ore' => 0, 'monthly_referrer_reward_cap_points' => 1,
                'reward_delay_days' => 30, 'reverse_rewards_on_refund' => true,
            ],
        ];
    }

    private function counts(): array
    {
        return array_combine(self::PROTECTED_TABLES, array_map(
            static fn (string $table): int => DB::table($table)->count(), self::PROTECTED_TABLES,
        ));
    }
}
