<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Rewards\RewardCouponService;
use Illuminate\Http\Request;

/**
 * Public / partner coupon redemption surface.
 *
 * R2A: READ-ONLY. Partner auth is not implemented yet, so the redeem
 * action is disabled and the gap is reported. This is intentional no-fake
 * behavior — we never pretend a coupon was paid out or redeemed.
 */
class PublicCouponRedeemController extends Controller
{
    public function show(Request $request, string $code, RewardCouponService $service)
    {
        if (! config('rewards.coupon_qr_enabled', false)) {
            return response()->view('public.coupon-redeem', [
                'enabled' => false,
                'coupon' => null,
                'reason' => null,
                'qrSvg' => null,
                'disclaimer' => config('rewards.no_fake_disclaimer'),
            ]);
        }

        [$coupon, $reason] = $service->validateCoupon($code);

        // Read-only in R2A: we render status, but do NOT call redeemCoupon().
        $qrSvg = null;
        if ($coupon && $reason === 'valid') {
            $qrSvg = $service->generateQrSvg($coupon);
        }

        return response()->view('public.coupon-redeem', [
            'enabled' => true,
            'coupon' => $coupon,
            'reason' => $reason,
            'qrSvg' => $qrSvg,
            'readOnly' => true, // R2A: redemption disabled until partner auth (R2B)
            'disclaimer' => config('rewards.no_fake_disclaimer'),
        ]);
    }
}
