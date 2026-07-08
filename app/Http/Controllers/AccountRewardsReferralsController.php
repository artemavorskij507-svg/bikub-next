<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Rewards\RewardReferralService;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use Illuminate\Http\Request;

/**
 * Customer LK — Referrals page.
 *
 * When the feature flag is OFF, this controller renders a safe disabled
 * state WITHOUT querying the (not-yet-created) reward tables. This keeps
 * the app bootable before migrations run (R1B).
 */
class AccountRewardsReferralsController extends Controller
{
    public function index(Request $request)
    {
        $enabled = config('rewards.referrals_enabled', false);

        if (! $enabled) {
            return view('account.rewards.referrals', [
                'enabled' => false,
                'disclaimer' => config('rewards.no_fake_disclaimer'),
            ]);
        }

        /** @var \App\Models\User $user */
        $user = $request->user();

        $code = app(RewardReferralService::class)->getOrCreateCodeForUser($user);
        $referrals = \App\Models\RewardReferral::where('referrer_user_id', $user->id)->latest()->get();

        $referralLink = url('/r/'.$code->code);
        $qrSvg = (new ImageRenderer(new RendererStyle(240, 2), new SvgImageBackEnd()))
            ->render((new Encoder)->encode($referralLink, ErrorCorrectionLevel::L()));

        return view('account.rewards.referrals', [
            'enabled' => true,
            'code' => $code,
            'referralLink' => $referralLink,
            'qrSvg' => $qrSvg,
            'referrals' => $referrals,
            'disclaimer' => config('rewards.no_fake_disclaimer'),
        ]);
    }
}
