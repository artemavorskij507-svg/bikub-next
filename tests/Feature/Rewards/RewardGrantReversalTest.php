<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use App\Models\Order;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\ServiceScenario;
use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use App\Services\Rewards\RewardGrantReversalBasis;
use App\Services\Rewards\RewardGrantReversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class RewardGrantReversalTest extends TestCase
{
    use RefreshDatabase;

    private function grant(string $state, int $remaining, int $redeemed = 0, array $rules = []): RewardCompletedOrderGrant
    {
        $user = User::factory()->create();
        $actor = User::factory()->create();
        $baseRules=[
            'program_enabled'=>true,'earning_enabled'=>true,'redemption_enabled'=>false,'referrals_enabled'=>false,
            'points_per_nok'=>1,'points_per_completed_order'=>0,'minimum_order_ore'=>0,'pending_days'=>0,
            'expiry_days'=>365,'expiring_window_days'=>30,'points_per_nok_redemption'=>100,
            'maximum_redemption_percent'=>20,'earning_reversal_mode'=>'debt','max_reward_debt_points'=>1000,
            'block_redemption_while_in_debt'=>true,'program_budget_monthly_ore'=>1000000,
            'safety'=>[
                'budget_timezone'=>'Europe/Oslo','budget_liability_rounding'=>'ceil',
                'per_user_monthly_earning_cap_points'=>100000,'pilot_cohort_enforced'=>false,
                'pilot_participant_limit'=>100,'initial_kill_switch_engaged'=>true,
                'reversal_releases_budget'=>false,'reversal_releases_user_cap'=>false,
                'kill_switch'=>[
                    'new_earnings'=>'block','pending_maturity'=>'block','new_redemption_reservations'=>'block',
                    'reserved_redemption_release'=>'allow','reserved_redemption_spend'=>'allow',
                    'reversal_accounting'=>'allow','expiry_accounting'=>'allow',
                ],
            ],
            'referrals'=>[
                'referrer_points'=>0,'referred_customer_points'=>0,'qualification_order_count'=>1,
                'minimum_qualifying_order_ore'=>0,'monthly_referrer_reward_cap_points'=>1,
                'reward_delay_days'=>30,'reverse_rewards_on_refund'=>true,
            ],
        ];
        $policy = RewardProgramPolicyVersion::create(['version'=>random_int(100,999999),'state'=>'draft','effective_from'=>now()->subDay(),'creation_reason'=>'test','created_by'=>$actor->id,'rules'=>array_replace_recursive($baseRules,$rules)]);
        \App\Models\RewardProgramSafetyState::create([
            'policy_version_id'=>$policy->id,
            'contract_checksum'=>app(\App\Services\Rewards\RewardSafetyContract::class)->checksum($policy->rules),
            'kill_switch_engaged'=>false,'generation'=>2,'reason_code'=>'test_disengaged',
            'changed_by'=>$actor->id,'changed_at'=>now(),
        ]);
        $scenario=ServiceScenario::firstOrCreate(['scenario_key'=>'test.reversal'],['slug'=>'test-reversal','title'=>'Test','service_type'=>'delivery','currency'=>'NOK','status'=>'active']);
        $order=Order::create(['order_number'=>'REV-'.random_int(10000,99999),'customer_id'=>$user->id,'service_scenario_id'=>$scenario->id,'service_scenario_key'=>$scenario->scenario_key,'customer_name'=>'Test','customer_email'=>'test@example.test','status'=>'completed','payment_status'=>'not_required','currency'=>'NOK','source'=>'test','locale'=>'en','metadata'=>[]]);
        $quoteId=DB::table('order_price_quotes')->insertGetId(['order_id'=>$order->id,'quote_number'=>'Q-'.random_int(10000,99999),'status'=>'accepted','currency'=>'NOK','subtotal'=>10,'fees_total'=>0,'discounts_total'=>0,'tax_total'=>0,'total'=>10,'accepted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
        $snapshotId=DB::table('order_price_quote_allocation_snapshots')->insertGetId(['uuid'=>(string)\Illuminate\Support\Str::uuid(),'order_id'=>$order->id,'order_price_quote_id'=>$quoteId,'accepted_by_user_id'=>$user->id,'accepted_at'=>now(),'calculation_version'=>'v1','canonical_lines'=>'[]','gross_bikube_eligible_ore'=>1000,'internal_discount_ore'=>0,'points_redemption_ore'=>0,'eligible_bikube_owned_amount_ore'=>1000,'quote_subtotal_ore'=>1000,'quote_fees_ore'=>0,'quote_discounts_ore'=>0,'quote_tax_ore'=>0,'quote_total_ore'=>1000,'checksum'=>str_repeat('a',64),'source'=>'test','created_at'=>now(),'updated_at'=>now()]);
        $grant=RewardCompletedOrderGrant::create(['uuid'=>(string) \Illuminate\Support\Str::uuid(),'user_id'=>$user->id,'order_id'=>$order->id,'accepted_quote_snapshot_id'=>$snapshotId,'policy_version_id'=>$policy->id,'earning_event_key'=>'test:'.\Illuminate\Support\Str::uuid(),'state'=>$state,'points_awarded'=>$remaining+$redeemed,'points_remaining'=>$remaining,'points_redeemed'=>$redeemed,'points_expired'=>0,'points_reversed'=>0,'eligible_amount_ore'=>1000,'matures_at'=>now()->subDay(),'expires_at'=>now()->addYear(),'policy_snapshot'=>$policy->auditState(),'eligibility_snapshot'=>[]]);
        return $grant;
    }

    private function basis(string $id = 'evt-1'): RewardGrantReversalBasis
    {
        return RewardGrantReversalBasis::trustedFullCancellation('order_cancellation_event', $id, 'full-cancellation:'.$id);
    }

    public function test_pending_grant_is_fully_reversed_idempotently_with_audit_and_ledger(): void
    {
        $g=$this->grant('pending',100);
        $service=$this->app->make(RewardGrantReversalService::class);
        $first=$service->reverse($g,$this->basis()); $second=$service->reverse($g,$this->basis());
        $this->assertTrue($first['reversed']); $this->assertFalse($second['reversed']);
        $g->refresh(); $this->assertSame('reversed',$g->state); $this->assertSame(0,$g->points_remaining); $this->assertSame(100,$g->points_reversed);
        $this->assertDatabaseCount('reward_grant_reversals',1);
        $this->assertSame(1,RewardPointLedger::where('idempotency_key','reward-grant-reversal:full-cancellation:evt-1')->count());
    }

    public function test_available_remaining_is_removed_and_spent_points_become_capped_debt(): void
    {
        $g=$this->grant('available',60,40);
        RewardLoyaltyBalance::create(['user_id'=>$g->user_id,'points_balance'=>60,'points_pending'=>0,'points_lifetime_earned'=>100,'points_lifetime_spent'=>40,'points_expired'=>0,'points_debt'=>0,'status'=>'active']);
        $result=$this->app->make(RewardGrantReversalService::class)->reverse($g,$this->basis('evt-debt'));
        $this->assertTrue($result['reversed']);
        $balance=RewardLoyaltyBalance::where('user_id',$g->user_id)->firstOrFail();
        $this->assertSame(0,$balance->points_balance); $this->assertSame(40,$balance->points_debt);
        $g->refresh(); $this->assertSame(100,$g->points_reversed); $this->assertSame(0,$g->points_redeemed);
    }

    public function test_block_policy_rejects_reversal_after_points_spent(): void
    {
        $g=$this->grant('available',0,25,['earning_reversal_mode'=>'block']);
        RewardLoyaltyBalance::create(['user_id'=>$g->user_id,'points_balance'=>0,'points_pending'=>0,'points_lifetime_earned'=>25,'points_lifetime_spent'=>25,'points_expired'=>0,'points_debt'=>0,'status'=>'active']);
        $this->expectExceptionMessage('earning_reversal_blocked_points_spent');
        $this->app->make(RewardGrantReversalService::class)->reverse($g,$this->basis('evt-block'));
    }

    public function test_kill_switch_applies_versioned_reversal_accounting_rule(): void
    {
        $allowed=$this->grant('pending',100);
        \App\Models\RewardProgramSafetyState::where('policy_version_id',$allowed->policy_version_id)
            ->update(['kill_switch_engaged'=>true,'generation'=>3]);
        $allowedResult=$this->app->make(RewardGrantReversalService::class)->reverse($allowed,$this->basis('evt-kill-allow'));
        $this->assertTrue($allowedResult['reversed']);
        $this->assertSame('reversed', $allowed->refresh()->state);
    }

    public function test_missing_safety_state_fails_reversal_closed(): void
    {
        $grant=$this->grant('pending',100);
        \App\Models\RewardProgramSafetyState::where('policy_version_id',$grant->policy_version_id)->delete();
        $result=$this->app->make(RewardGrantReversalService::class)->reverse($grant,$this->basis('evt-missing-state'));
        $this->assertFalse($result['reversed']);
        $this->assertSame('safety_state_missing',$result['reason']);
        $this->assertSame('pending',$grant->refresh()->state);
    }

    public function test_missing_frozen_policy_provenance_fails_reversal_closed(): void
    {
        $grant=$this->grant('pending',100);
        DB::table('reward_completed_order_grants')->where('id',$grant->id)->update(['policy_snapshot'=>null]);

        $result=$this->app->make(RewardGrantReversalService::class)->reverse($grant->fresh(),$this->basis('evt-missing-provenance'));

        $this->assertFalse($result['reversed']);
        $this->assertSame('safety_policy_provenance_missing',$result['reason']);
        $this->assertSame('pending',$grant->refresh()->state);
    }

    public function test_partial_refund_fails_closed_without_trusted_snapshot(): void
    {
        $this->expectExceptionMessage('trusted_partial_refund_snapshot_missing');
        RewardGrantReversalBasis::trustedPartialRefund('refund_event','r-1','partial:r-1');
    }

    public function test_future_maturity_settles_debt_before_available_credit(): void
    {
        $g=$this->grant('pending',100);
        RewardLoyaltyBalance::create(['user_id'=>$g->user_id,'points_balance'=>0,'points_pending'=>0,'points_lifetime_earned'=>0,'points_lifetime_spent'=>0,'points_expired'=>0,'points_debt'=>70,'status'=>'active']);
        $this->app->make(\App\Services\Rewards\RewardGrantLifecycleService::class)->mature($g->id);
        $b=RewardLoyaltyBalance::where('user_id',$g->user_id)->firstOrFail();
        $this->assertSame(0,$b->points_debt); $this->assertSame(30,$b->points_balance); $this->assertSame(30,RewardPointLedger::where('idempotency_key','completed-order-grant:'.$g->id.':mature')->value('points_delta'));
    }
}
