<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RewardCoupon;
use App\Models\RewardStorePartner;
use App\Models\User;
use App\Services\Rewards\RewardCouponService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Public / partner coupon redemption surface.
 *
 * R2C3: POST redemption is enabled for authenticated users who are linked
 * (active, role owner|operator) to the coupon's store partner. Read-only GET
 * still works for guests. No payment / payout / wallet / bonus is involved.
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
                'readOnly' => true,
                'canRedeem' => false,
                'disclaimer' => config('rewards.no_fake_disclaimer'),
            ]);
        }

        [$coupon, $reason] = $service->validateCoupon($code);

        $qrSvg = null;
        if ($coupon && $reason === 'valid') {
            $qrSvg = $service->generateQrSvg($coupon);
        }

        return response()->view('public.coupon-redeem', [
            'enabled' => true,
            'coupon' => $coupon,
            'reason' => $reason,
            'qrSvg' => $qrSvg,
            'readOnly' => false,
            'canRedeem' => $this->canRedeem($coupon),
            'disclaimer' => config('rewards.no_fake_disclaimer'),
        ]);
    }

    /**
     * POST redemption. Authenticated + partner-linked only.
     * No GET mutation; CSRF + auth + throttle handled by route/middleware.
     */
    public function redeem(Request $request, string $code, RewardCouponService $service)
    {
        if (! config('rewards.coupon_qr_enabled', false)) {
            abort(403, 'Coupon program not active.');
        }

        $user = Auth::user();
        if (! $user) {
            abort(401, 'Authentication required.');
        }

        [$coupon, $reason] = $service->validateCoupon($code);

        if (! $coupon) {
            return back()->withErrors(['coupon' => 'Coupon not found.'])->withInput();
        }

        // Partner-link gate: must be active owner|operator of the coupon's partner.
        if (! $this->canRedeem($coupon, $user)) {
            return back()
                ->withErrors(['coupon' => 'You are not authorized to redeem this coupon at this partner.'])
                ->withInput();
        }

        $partner = $coupon->store_partner_id
            ? RewardStorePartner::find($coupon->store_partner_id)
            : null;

        // Idempotency fingerprint (double-click / replay safe).
        $fingerprint = sha1($user->id.'|'.$coupon->id.'|'.$request->ip().'|'.($request->header('User-Agent') ?? ''));

        $result = $service->redeemCoupon($code, $partner, $user, [
            'fingerprint' => $fingerprint,
            'ip' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'redeemed_at' => now()->toIso8601String(),
            'test_run' => 'R2C3',
        ]);

        if (! $result['ok']) {
            return back()
                ->withErrors(['coupon' => $this->reasonMessage($result['reason'])])
                ->withInput();
        }

        $successData = [
            'redemption_id' => $result['redemption_id'] ?? null,
            'redeemed_at' => $result['coupon']->redeemed_at?->toIso8601String(),
            'coupon_code' => $result['coupon']->code,
        ];

        return back()->with('redeem_success', true)->with('redeem_success_data', $successData);
    }

    /**
     * Whether the current user may redeem this coupon.
     * Guest => false. Authenticated => only if linked active owner|operator
     * of the coupon's store partner (if any).
     */
    protected function canRedeem(?RewardCoupon $coupon, ?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $coupon || ! $user) {
            return false;
        }

        // Coupons without a store partner cannot be redeemed by a partner flow.
        if (! $coupon->store_partner_id) {
            return false;
        }

        return $user->canRedeemForPartner($coupon->store_partner_id);
    }

    protected function reasonMessage(?string $reason): string
    {
        return match ($reason) {
            'revoked' => 'This coupon is revoked.',
            'expired' => 'This coupon is expired.',
            'already_redeemed' => 'This coupon was already redeemed.',
            'max_uses_reached' => 'This coupon has reached its usage limit.',
            'not_active' => 'This coupon is not active.',
            default => 'This coupon cannot be redeemed.',
        };
    }
}
