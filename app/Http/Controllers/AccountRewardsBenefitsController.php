<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\RewardBenefitEntitlement;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointRedemption;
use App\Services\Rewards\RewardPointRedemptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountRewardsBenefitsController extends Controller
{
    public function index(Request $request, RewardPointRedemptionService $service)
    {
        $user = $request->user();
        return view('account.rewards.benefits', [
            'activated'=>(bool) config('reward_benefits.activation_enabled', false),
            'catalog'=>$service->catalog(),
            'entitlements'=>RewardBenefitEntitlement::where('user_id', $user->id)->latest()->get(),
            'redemptions'=>RewardPointRedemption::where('user_id', $user->id)->latest()->get(),
            'balance'=>RewardLoyaltyBalance::where('user_id', $user->id)->first(),
            'orders'=>Order::where('customer_id', $user->id)->whereNotIn('status', ['completed','cancelled'])->latest()->limit(20)->get(),
        ]);
    }

    public function reserve(Request $request, RewardPointRedemptionService $service): RedirectResponse
    {
        abort_unless(config('reward_benefits.activation_enabled', false), 403, 'Benefits are implemented but not activated.');
        $data = $request->validate(['order_id'=>['required','integer'],'benefit_key'=>['required','string']]);
        $order = Order::where('customer_id', $request->user()->id)->findOrFail($data['order_id']);
        $redemption = $service->reserve($request->user(), $order, $data['benefit_key']);
        $quote = $order->latestPriceQuote();
        if (! $quote) return back()->withErrors(['benefit'=>'A server-generated quote is required before applying a benefit.']);
        $service->apply($redemption, $request->user(), $quote);
        return back()->with('status', 'Benefit reserved and applied to the order quote.');
    }
}
