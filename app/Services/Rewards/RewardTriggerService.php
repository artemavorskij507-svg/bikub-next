<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\RewardBonusCampaign;
use App\Models\RewardCouponRedemption;
use App\Models\RewardReferral;
use Illuminate\Support\Facades\Config;

/**
 * R3F-B — Reward auto-trigger service SKELETON.
 *
 * This is a disabled, no-op skeleton. It is NOT wired into any
 * referral / coupon / order flow yet. No points are granted.
 *
 * Activation happens only in later waves (R3F-C / D / E) and requires
 * owner approval plus the relevant feature flags enabled.
 *
 * No-fake: loyalty points are pilot benefits only. Never a payment,
 * never transferable, never mixed with worker rewards.
 */
class RewardTriggerService
{
    /**
     * Master switch. When false, every trigger is a no-op.
     */
    private function triggersActive(): bool
    {
        return (bool) Config::get('rewards.auto_triggers_enabled', false);
    }

    /**
     * Referral qualified trigger (skeleton, disabled).
     *
     * Intended (R3F-C): grant points to the referrer only, after the
     * referral becomes qualified. Idempotency key:
     *   referral-qualified:{referral_id}:referrer
     */
    public function onReferralQualified(RewardReferral $referral): void
    {
        if (! $this->triggersActive()) {
            return;
        }
        if (! Config::get('rewards.referral_points_enabled', false)) {
            return;
        }
        // R3F-C: look up active campaign by type "referral_qualified",
        // then idempotent grant via RewardBonusService + RewardLoyaltyService.
        // Not implemented in R3F-B.
    }

    /**
     * Coupon redeemed trigger (skeleton, disabled).
     *
     * Intended (R3F-E): grant points to the customer only, after an
     * accepted redemption. Idempotency key:
     *   coupon-redeemed:{redemption_id}:customer
     */
    public function onCouponRedeemed(RewardCouponRedemption $redemption): void
    {
        if (! $this->triggersActive()) {
            return;
        }
        if (! Config::get('rewards.coupon_points_enabled', false)) {
            return;
        }
        // R3F-E: look up active campaign by type "coupon_redeemed",
        // then idempotent grant. Not implemented in R3F-B.
    }

    /**
     * Order completed trigger (skeleton, disabled).
     *
     * Intended (R3F-D): grant points to the customer only, after the
     * order is completed and confirmed by the customer. Idempotency key:
     *   order-completed:{order_id}:customer
     */
    public function onOrderCompleted(Order $order): void
    {
        if (! $this->triggersActive()) {
            return;
        }
        if (! Config::get('rewards.order_points_enabled', false)) {
            return;
        }
        // R3F-D: look up active campaign by type "order_completed",
        // then idempotent grant after customer confirmation.
        // Not implemented in R3F-B.
    }

    /**
     * Build the idempotency key for a trigger event.
     * Used by later waves; deterministic so retries never double-grant.
     */
    public function idempotencyKey(string $event, int|string $sourceId, string $role): string
    {
        return "{$event}:{$sourceId}:{$role}";
    }

    /**
     * Find one active campaign by type (designed, used in later waves).
     *
     * Rules: status active, reward_type loyalty, points_value > 0,
     * starts_at/ends_at window respected, max_uses not exceeded.
     */
    protected function activeCampaign(string $type): ?RewardBonusCampaign
    {
        if (! $this->triggersActive()) {
            return null;
        }

        return RewardBonusCampaign::query()
            ->where('type', $type)
            ->where('status', 'active')
            ->where('reward_type', 'loyalty')
            ->where('points_value', '>', 0)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
            })
            ->first();
    }
}
