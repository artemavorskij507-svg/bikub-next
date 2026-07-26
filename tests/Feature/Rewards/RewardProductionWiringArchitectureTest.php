<?php

declare(strict_types=1);

namespace Tests\Feature\Rewards;

use Tests\TestCase;

final class RewardProductionWiringArchitectureTest extends TestCase
{
    public function test_customer_completion_persists_a_durable_reward_job_inside_the_acceptance_transaction(): void
    {
        $source = file_get_contents(app_path('Services/Orders/OrderCompletionService.php'));

        $this->assertIsString($source);
        $this->assertStringContainsString('CreateCompletedOrderRewardGrant::dispatch(', $source);
        $this->assertStringContainsString('->beforeCommit()', $source);
        $this->assertStringNotContainsString('DB::afterCommit(', $source);
        $this->assertStringNotContainsString('CompletedOrderGrantService::class', $source);
        $this->assertStringNotContainsString('RewardTriggerService::class)->onOrderCompleted', $source);
    }

    public function test_rollout_enables_only_policy_driven_order_earning_modules(): void
    {
        $this->assertTrue((bool) config('reward_benefits.activation_enabled'));
        $this->assertTrue((bool) config('rewards.auto_triggers_enabled'));
        $this->assertTrue((bool) config('rewards.order_points_enabled'));
        $this->assertTrue((bool) config('rewards.wallet_enabled'));
        $this->assertFalse((bool) config('rewards.referral_points_enabled'));
        $this->assertFalse((bool) config('rewards.coupon_points_enabled'));
    }

    public function test_reconciliation_advances_cursor_only_after_durable_dispatch(): void
    {
        $source = file_get_contents(app_path('Console/Commands/ReconcileMissingCompletedOrderRewardGrants.php'));

        $dispatch = strpos($source, 'CreateCompletedOrderRewardGrant::dispatch');
        $cursor = strpos($source, 'Cache::put($cursorKey');

        $this->assertIsInt($dispatch);
        $this->assertIsInt($cursor);
        $this->assertLessThan($cursor, $dispatch);
    }
}
