<?php

declare(strict_types=1);

namespace Tests\Feature\Account;

use App\Http\Controllers\AccountRewardsApiController;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointLedger;
use App\Models\User;
use App\Services\Rewards\RewardReferralService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Rewards API contract truth. Proves the rewards read-model returns REAL,
 * customer-owned data and never invents balances/points/coupons, and that
 * inactive modules are surfaced as inactive (read-only) rather than faked.
 */
final class RewardsContractTest extends TestCase
{
    use RefreshDatabase;

    private function actingRewards(User $u): array
    {
        $c = new AccountRewardsApiController();
        $req = new Request();
        $req->setUserResolver(fn () => $u);
        $res = $c->index($req);
        return json_decode($res->getContent(), true)['data'];
    }

    public function test_real_balance_and_lifetime_scoped_to_customer(): void
    {
        $owner = User::factory()->create(['is_test_fixture' => true]);
        $other = User::factory()->create(['is_test_fixture' => true]);

        RewardLoyaltyBalance::create([
            'user_id' => $owner->id,
            'points_balance' => 1200,
            'points_pending' => 150,
        ]);
        RewardPointLedger::create(['user_id' => $owner->id, 'entry_type' => 'earn', 'points_delta' => 2000, 'balance_after' => 2000]);
        RewardPointLedger::create(['user_id' => $owner->id, 'entry_type' => 'spend', 'points_delta' => -800, 'balance_after' => 1200]);

        RewardLoyaltyBalance::create([
            'user_id' => $other->id,
            'points_balance' => 99999,
        ]);
        RewardPointLedger::create(['user_id' => $other->id, 'entry_type' => 'earn', 'points_delta' => 50000, 'balance_after' => 50000]);

        $d = $this->actingRewards($owner);

        $this->assertSame(1200, $d['balance']);
        $this->assertSame(150, $d['pending']);
        $this->assertSame(2000, $d['lifetime']['earned']);
        $this->assertSame(800, $d['lifetime']['spent']);
        // never leaks the other customer's balance
        $this->assertNotEquals(99999, $d['balance']);
    }

    public function test_no_coupons_when_none_exist(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $d = $this->actingRewards($u);
        $this->assertSame([], $d['coupons']);
        $this->assertFalse($d['benefits']['activated']);
    }

    public function test_referral_code_creation_is_idempotent(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $svc = app(RewardReferralService::class);

        $first = $svc->getOrCreateCodeForUser($u);
        $second = $svc->getOrCreateCodeForUser($u);

        $this->assertSame($first->code, $second->code);
        $this->assertSame(1, \App\Models\RewardReferralCode::where('user_id', $u->id)->count());
    }

    public function test_feature_flags_reflect_real_capability_state(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        config(['rewards.referrals_enabled' => false]);
        $d = $this->actingRewards($u);
        $this->assertFalse($d['capabilities']['referrals']);
        config(['rewards.referrals_enabled' => true]);
    }

    public function test_disclaimers_present_and_read_only_honest(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $d = $this->actingRewards($u);
        $this->assertNotEmpty($d['disclaimers']['loyalty']);
        $this->assertArrayHasKey('catalog', $d['benefits']);
    }

    public function test_no_payment_or_redemption_side_effects(): void
    {
        $u = User::factory()->create(['is_test_fixture' => true]);
        $before = \App\Models\RewardCoupon::count() + \App\Models\RewardReferral::count();
        $this->actingRewards($u);
        $after = \App\Models\RewardCoupon::count() + \App\Models\RewardReferral::count();
        $this->assertSame($before, $after);
    }
}
