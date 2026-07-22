<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Models\RewardReferralCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Public endpoint-level guards; detailed projection cases live in CustomerRewardsReadModelTest. */
final class RewardsContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_rewards_contract_is_read_only_and_contains_no_money_shape(): void
    {
        $user = User::factory()->create();
        $before = RewardReferralCode::count();
        $response = $this->actingAs($user)->getJson('/account/api/rewards/api')->assertOk()
            ->assertJsonPath('data.summary.availablePoints', 0)
            ->assertJsonPath('data.summary.pendingEarningPoints', 0)
            ->assertJsonPath('data.summary.reservedRedemptionPoints', 0)
            ->assertJsonPath('data.summary.debtPoints', 0)
            ->assertJsonPath('data.capabilities.customerRedemption', false);
        $this->assertSame($before, RewardReferralCode::count());
        foreach (['total', 'currency', 'wallet', 'cash'] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $response->getContent());
        }
    }

    public function test_customer_reward_redemption_mutation_route_is_not_exposed(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(Route::has('account.rewards.benefits.reserve'));
        $this->actingAs($user)
            ->postJson('/account/rewards/benefits/reserve', ['benefit_key' => 'legacy'])
            ->assertMethodNotAllowed();
    }
}
