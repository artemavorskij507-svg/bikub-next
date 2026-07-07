<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Rewards\RewardReferralService;
use Illuminate\Http\Request;

/**
 * Public referral landing /r/{code}.
 *
 * Does NOT auto-create a user. If the code is valid we remember it in the
 * session so a later signup flow can attach the referral. Invalid/revoked
 * codes show a safe message. No DB mutation of reward tables happens here
 * unless the flag is enabled AND the code validates (read-only lookup).
 */
class PublicReferralController extends Controller
{
    public function show(Request $request, string $code)
    {
        $enabled = config('rewards.referrals_enabled', false);

        if (! $enabled) {
            return view('public.referral-landing', [
                'enabled' => false,
                'valid' => false,
                'code' => $code,
                'disclaimer' => config('rewards.no_fake_disclaimer'),
            ]);
        }

        $codeModel = app(RewardReferralService::class)->validateCode($code);

        if (! $codeModel) {
            return view('public.referral-landing', [
                'enabled' => true,
                'valid' => false,
                'code' => $code,
                'disclaimer' => config('rewards.no_fake_disclaimer'),
            ]);
        }

        // Safe: store intent only, no user created.
        session(['pending_referral_code' => $codeModel->code]);

        return view('public.referral-landing', [
            'enabled' => true,
            'valid' => true,
            'code' => $codeModel->code,
            'disclaimer' => config('rewards.no_fake_disclaimer'),
        ]);
    }
}
