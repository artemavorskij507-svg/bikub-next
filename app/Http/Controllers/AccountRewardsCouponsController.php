<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RewardCoupon;
use App\Services\Rewards\RewardCouponService;
use Illuminate\Http\Request;

class AccountRewardsCouponsController extends Controller
{
    public function index(Request $request, RewardCouponService $couponService)
    {
        $coupons = RewardCoupon::query()
            ->with(['storePartner'])
            ->where('user_id', $request->user()->id)
            ->orderByRaw("case when status = 'active' then 0 when status = 'redeemed' then 1 else 2 end")
            ->latest('updated_at')
            ->get();

        $qrSvgByCoupon = [];
        foreach ($coupons as $coupon) {
            if (config('rewards.coupon_qr_enabled', false)) {
                $qrSvgByCoupon[$coupon->uuid] = $couponService->generateQrSvg($coupon);
            }
        }

        return view('account.rewards.coupons', [
            'coupons' => $coupons,
            'qrSvgByCoupon' => $qrSvgByCoupon,
        ]);
    }
}
