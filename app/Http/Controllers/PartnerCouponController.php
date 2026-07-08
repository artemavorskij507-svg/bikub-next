<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RewardStorePartner;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Partner coupon helper (R2C4).
 *
 * Auth-only, linked-partner-only entry point for manual coupon code entry.
 * No camera/scanner packages. Just validates the operator is linked to at
 * least one active store partner, then forwards to the public redeem page.
 * No payment / payout / wallet / bonus is involved.
 */
class PartnerCouponController extends Controller
{
    public function hub(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Authentication required.');
        }

        $linkedPartners = RewardStorePartner::query()
            ->whereHas('users', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->whereIn('role', ['owner', 'operator']);
            })
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        if ($linkedPartners->isEmpty()) {
            return response()->view('partner.coupons', [
                'linkedPartners' => collect(),
                'notLinked' => true,
            ]);
        }

        return response()->view('partner.coupons', [
            'linkedPartners' => $linkedPartners,
            'notLinked' => false,
        ]);
    }

    public function lookup(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Authentication required.');
        }

        $code = trim((string) $request->input('code', ''));
        if ($code === '') {
            return back()->withErrors(['code' => 'Enter a coupon code.'])->withInput();
        }

        // Operator must be linked to at least one active partner to use this hub.
        $isLinked = RewardStorePartner::query()
            ->whereHas('users', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->whereIn('role', ['owner', 'operator']);
            })
            ->where('status', 'active')
            ->exists();

        if (! $isLinked) {
            return back()->withErrors(['code' => 'You are not linked to any active store partner.'])->withInput();
        }

        return redirect()->route('coupon.redeem', ['code' => $code]);
    }
}
