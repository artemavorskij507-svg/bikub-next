<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\RewardReferral;
use App\Models\RewardReferralCode;
use App\Models\User;
use App\Services\Rewards\RewardTriggerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * RewardReferralService — referral status tracking only.
 *
 * NO reward points are granted here.
 * NO bonus is granted here.
 * NO wallet mutation happens here.
 * NO money / payout / payment capture happens here.
 *
 * This service only tracks the lifecycle of referral codes and referrals
 * (registered -> qualified) so that a later, explicitly-approved wave can
 * attach rewards without retrofitting safety later.
 */
class RewardReferralService
{
    public function getOrCreateCodeForUser(User $user): RewardReferralCode
    {
        $existing = RewardReferralCode::where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($user) {
            $prefix = (string) (config('rewards.referral_code_prefix') ?? 'BIK-');
            $length = (int) (config('rewards.referral_code_length') ?? 8);

            do {
                $code = $prefix.strtoupper(Str::random($length));
            } while (RewardReferralCode::where('code', $code)->exists());

            return RewardReferralCode::create([
                'user_id' => $user->id,
                'code' => $code,
                'status' => 'active',
                'uses_count' => 0,
            ]);
        });
    }

    public function validateCode(string $code): ?RewardReferralCode
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $model = RewardReferralCode::where('code', $code)->first();
        if (! $model || $model->status !== 'active') {
            return null;
        }

        return $model;
    }

    public function registerReferral(string $code, ?User $newUser, array $context = []): ?RewardReferral
    {
        $codeModel = $this->validateCode($code);
        if (! $codeModel) {
            return null;
        }

        // Block self-referral: a user cannot refer themselves.
        if ($newUser && $newUser->id === $codeModel->user_id) {
            return null;
        }

        // One referred user cannot be referred multiple times.
        if ($newUser) {
            $existing = RewardReferral::where('referred_user_id', $newUser->id)->first();
            if ($existing) {
                return $existing;
            }
        }

        // Respect configured maximum uses.
        if ($codeModel->max_uses !== null && $codeModel->uses_count >= $codeModel->max_uses) {
            return null;
        }

        return DB::transaction(function () use ($codeModel, $newUser, $context) {
            $referral = RewardReferral::create([
                'referrer_user_id' => $codeModel->user_id,
                'referred_user_id' => $newUser?->id,
                'referral_code_id' => $codeModel->id,
                'status' => $newUser ? 'registered' : 'pending',
                'metadata' => $context ?: null,
            ]);

            if ($newUser) {
                $codeModel->increment('uses_count');
            }

            return $referral;
        });
    }

    public function markRegistered(RewardReferral $referral): void
    {
        if ($referral->status === 'pending' && $referral->referred_user_id) {
            $referral->update(['status' => 'registered']);
        }
    }

    /**
     * Mark a referral as qualified against a completed order.
     * Status tracking only — no reward, no points, no payout.
     */
    public function markQualified(RewardReferral $referral, Order $order): void
    {
        $referral->update([
            'status' => 'qualified',
            'qualifying_order_id' => $order->id,
            'qualified_at' => now(),
        ]);

        // R3F-C: fire referral-qualified loyalty trigger. Disabled by default
        // and fully non-blocking — any failure is logged, never breaks
        // referral qualification. No payment/payout/dispatch coupling.
        try {
            app(RewardTriggerService::class)->onReferralQualified($referral);
        } catch (\Throwable $e) {
            Log::warning('R3F referral trigger call failed (non-blocking): '.$e->getMessage(), [
                'referral_id' => $referral->id,
            ]);
        }
    }

    public function rejectForFraud(RewardReferral $referral, ?string $reason = null, array $flags = []): void
    {
        $referral->update([
            'status' => 'rejected',
            'rejected_reason' => $reason,
            'fraud_flags' => $flags ?: null,
        ]);
    }

    public function revokeCode(RewardReferralCode $codeModel, ?string $reason = null): void
    {
        $codeModel->update([
            'status' => 'revoked',
            'metadata' => array_merge((array) $codeModel->metadata, [
                'revoked_reason' => $reason,
                'revoked_at' => now()->toDateTimeString(),
            ]),
        ]);
    }
}
