<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\{RewardBenefitEntitlement, RewardCoupon, RewardLoyaltyBalance, RewardPointLedger, RewardPointRedemption, RewardReferral, RewardReferralCode};
use App\Services\Rewards\RewardPointRedemptionService;
use Illuminate\Http\Request;

final class AccountRewardsController extends Controller
{
    public function __invoke(Request $request, RewardPointRedemptionService $catalog)
    {
        $user = $request->user();
        $balance = RewardLoyaltyBalance::query()->where('user_id', $user->id)->first();
        $available = (int) ($balance?->points_balance ?? 0);
        $reserved = (int) ($balance?->points_pending ?? 0);

        $code = config('rewards.referrals_enabled', false)
            ? RewardReferralCode::query()->where('user_id', $user->id)->first()
            : null;

        return view('account.rewards.index', [
            'available' => $available,
            'reserved' => $reserved,
            'total' => $available + $reserved,
            'catalog' => $catalog->catalog(),
            'redemptionAvailable' => (bool) config('reward_benefits.activation_enabled', false),
            'code' => $code,
            'referrals' => RewardReferral::query()->where('referrer_user_id', $user->id)->latest()->limit(5)->get(),
            'coupons' => RewardCoupon::query()->where('user_id', $user->id)->latest('updated_at')->limit(5)->get(),
            'entitlements' => RewardBenefitEntitlement::query()->where('user_id', $user->id)->latest()->limit(5)->get(),
            'redemptions' => RewardPointRedemption::query()->where('user_id', $user->id)->latest()->limit(5)->get(),
            'history' => RewardPointLedger::query()->where('user_id', $user->id)->latest()->limit(10)->get(),
        ]);
    }
}
