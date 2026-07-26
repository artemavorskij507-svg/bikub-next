<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\Order;
use App\Models\OrderPriceQuoteAllocationSnapshot;
use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardGrantReversal;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointRedemption;
use App\Models\RewardPointRedemptionAllocation;
use App\Models\RewardProgramPolicyVersion;
use App\Models\ServiceScenario;
use App\Models\User;
use App\Services\Finance\ManualQuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CustomerRewardsReadModelTest extends TestCase
{
    use RefreshDatabase;

    private function truth(User $user, int $version = 1, bool $activate = true): array
    {
        $scenario = ServiceScenario::firstOrCreate(['scenario_key' => 'test.customer-rewards'], ['slug' => 'test-customer-rewards', 'title' => 'Test', 'service_type' => 'delivery', 'currency' => 'NOK', 'status' => 'active']);
        $order = Order::create(['order_number' => 'RW-'.uniqid(), 'customer_id' => $user->id, 'service_scenario_id' => $scenario->id, 'service_scenario_key' => $scenario->scenario_key, 'customer_name' => 'Customer', 'customer_email' => $user->email, 'status' => 'submitted', 'payment_status' => 'not_required', 'currency' => 'NOK', 'source' => 'public_manual_quote', 'locale' => 'en', 'metadata' => ['intake' => ['quote_type' => true]]]);
        $quotes = app(ManualQuoteService::class);
        $quotes->prepare($order, $user, ['subtotal' => '100.00', 'fees_total' => '0', 'tax_total' => '0', 'total' => '100.00', 'currency' => 'NOK', 'canonical_lines' => [['code' => 'svc', 'label' => 'Service', 'category' => 'service_fee', 'amount_ore' => 10000, 'revenue_owner' => 'bikube', 'rewards_eligible' => true, 'refundable' => false, 'source' => 'test', 'calculation_version' => 'v1', 'metadata' => []]]]);
        $quotes->accept($order, $user);
        $policy = RewardProgramPolicyVersion::create(['version' => $version, 'state' => 'draft', 'effective_from' => now()->subMinute(), 'creation_reason' => 'test', 'created_by' => $user->id, 'rules' => ['program_enabled' => true, 'earning_enabled' => true, 'redemption_enabled' => true, 'referrals_enabled' => false, 'points_per_nok' => 1, 'points_per_completed_order' => 0, 'minimum_order_ore' => 0, 'pending_days' => 1, 'expiry_days' => 365, 'points_per_nok_redemption' => 100, 'maximum_redemption_percent' => 20, 'referrals' => []]]);
        if ($activate) {
            $policy->forceFill(['state' => 'active', 'activated_by' => $user->id, 'activated_at' => now(), 'activation_reason' => 'test'])->save();
        }
        return compact('order', 'policy');
    }

    private function grant(User $user, array $truth, string $state, int $awarded, int $remaining, ?string $expiresAt = null): RewardCompletedOrderGrant
    {
        return RewardCompletedOrderGrant::create(['uuid' => (string) Str::uuid(), 'user_id' => $user->id, 'order_id' => $truth['order']->id, 'accepted_quote_snapshot_id' => OrderPriceQuoteAllocationSnapshot::where('order_id', $truth['order']->id)->value('id'), 'policy_version_id' => $truth['policy']->id, 'earning_event_key' => 'read:'.uniqid(), 'state' => $state, 'points_awarded' => $awarded, 'points_remaining' => $remaining, 'points_redeemed' => $awarded - $remaining, 'points_expired' => 0, 'points_reversed' => 0, 'eligible_amount_ore' => 10000, 'matures_at' => now()->addDay(), 'expires_at' => $expiresAt, 'policy_snapshot' => [], 'eligibility_snapshot' => []]);
    }

    public function test_guest_is_rejected(): void
    {
        $this->getJson('/account/api/rewards/api')->assertUnauthorized();
    }

    public function test_contract_is_owned_read_only_and_separates_point_states(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $truth = $this->truth($owner);
        $otherTruth = $this->truth($other, 2, false);
        RewardLoyaltyBalance::create(['user_id' => $owner->id, 'points_balance' => 700, 'points_pending' => 90, 'points_debt' => 30]);
        RewardLoyaltyBalance::create(['user_id' => $other->id, 'points_balance' => 999999, 'points_pending' => 888888, 'points_debt' => 777777]);
        $this->grant($owner, $truth, 'pending', 120, 120);
        $this->grant($owner, $truth, 'held', 80, 80);
        $this->grant($owner, $truth, 'available', 300, 300, now()->addDays(10)->toIso8601String());
        $this->grant($other, $otherTruth, 'pending', 666666, 666666);

        $before = [RewardCompletedOrderGrant::count(), RewardPointRedemption::count(), \App\Models\RewardReferralCode::count()];
        $response = $this->actingAs($owner)->getJson('/account/api/rewards/api')->assertOk();
        $after = [RewardCompletedOrderGrant::count(), RewardPointRedemption::count(), \App\Models\RewardReferralCode::count()];

        $response->assertJsonPath('data.summary.availablePoints', 700)
            ->assertJsonPath('data.summary.pendingEarningPoints', 200)
            ->assertJsonPath('data.summary.reservedRedemptionPoints', 90)
            ->assertJsonPath('data.summary.expiringPoints', 300)
            ->assertJsonPath('data.summary.debtPoints', 30)
            ->assertJsonPath('data.capabilities.policy.redemption', false)
            ->assertJsonPath('data.capabilities.customerRedemption', false)
            ->assertJsonCount(3, 'data.earningHistory');
        $this->assertSame($before, $after);
        $this->assertStringNotContainsString('666666', $response->getContent());
        foreach (['total', 'nok', 'øre', 'currency', 'wallet', 'cash', 'amountOre', 'redemptionValueOre'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $response->getContent(), "Forbidden rewards contract term: {$forbidden}");
        }
    }

    public function test_owned_redemption_allocations_and_reversals_are_returned_without_cross_user_leak(): void
    {
        $owner = User::factory()->create();
        $truth = $this->truth($owner);
        RewardLoyaltyBalance::create(['user_id' => $owner->id, 'points_balance' => 100]);
        $grant = $this->grant($owner, $truth, 'available', 100, 60);
        $redemption = RewardPointRedemption::create(['user_id' => $owner->id, 'order_id' => $truth['order']->id, 'benefit_key' => 'grant_points', 'status' => 'spent', 'points_cost' => 40, 'policy_snapshot' => [], 'reservation_key' => 'read-reserve-'.uniqid(), 'reserved_at' => now(), 'requested_points' => 40, 'allocated_points' => 40, 'allocation_checksum' => hash('sha256', uniqid()), 'frozen_policy_snapshot' => []]);
        RewardPointRedemptionAllocation::create(['reward_point_redemption_id' => $redemption->id, 'reward_completed_order_grant_id' => $grant->id, 'points_allocated' => 40, 'sequence' => 1, 'allocation_key' => 'read-allocation-'.uniqid()]);
        RewardGrantReversal::create(['reward_completed_order_grant_id' => $grant->id, 'user_id' => $owner->id, 'basis_type' => 'refund', 'basis_id' => 'R1', 'idempotency_key' => 'read-reversal-'.uniqid(), 'scope' => 'partial', 'points_reversed' => 10, 'debt_created' => 5, 'policy_snapshot' => [], 'basis_snapshot' => []]);

        $response = $this->actingAs($owner)->getJson('/account/api/rewards/api')->assertOk();
        $response->assertJsonPath('data.redemptionHistory.0.orderNumber', $truth['order']->order_number)
            ->assertJsonPath('data.redemptionHistory.0.allocations.0.points', 40)
            ->assertJsonPath('data.reversalHistory.0.pointsReversed', 10)
            ->assertJsonPath('data.reversalHistory.0.debtPointsCreated', 5);
    }
}
