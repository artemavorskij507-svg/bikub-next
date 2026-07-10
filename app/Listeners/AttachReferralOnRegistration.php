<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Rewards\RewardReferralService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;

/**
 * Attach a pending referral code to a newly registered user.
 *
 * Safety contract (no-fake / no-break):
 * - Registration must NEVER fail because of referral logic.
 * - Runs only when rewards.referrals_enabled flag is true.
 * - Invalid / revoked / expired codes are skipped silently (user still created).
 * - Any exception is swallowed + logged; the user is already persisted.
 * - No money / points / bonus / wallet / payout / payment / dispatch mutation.
 */
class AttachReferralOnRegistration
{
    public function handle(Registered $event): void
    {
        if (! config('rewards.referrals_enabled', false)) {
            return;
        }

        $code = session('pending_referral_code');
        session()->forget('pending_referral_code');

        if (! $code || ! $event->user) {
            return;
        }

        try {
            $referral = app(RewardReferralService::class)->registerReferral(
                (string) $code,
                $event->user,
                ['source' => 'fortify_signup']
            );

            if ($referral && config('reward_benefits.activation_enabled', false)) {
                app(\App\Services\Rewards\RewardReferralBenefitService::class)->issueForReferral($referral);
            }
        } catch (\Throwable $e) {
            // Registration already succeeded; never surface referral errors.
            Log::warning('Referral attach skipped during signup: '.$e->getMessage());
        }
    }
}
