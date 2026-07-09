<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\Order;
use App\Models\RewardBonusCampaign;
use App\Models\RewardCouponRedemption;
use App\Models\RewardReferral;
use App\Models\RewardUserBonus;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

/**
 * R3F-B / R3F-C / R3F-D — Reward auto-trigger service.
 *
 * Implemented triggers:
 *  - referral-qualified (R3F-C) — grants to referrer
 *  - order-completed    (R3F-D) — grants to customer
 *
 * Coupon trigger remains a disabled skeleton (R3F-E — not implemented).
 *
 * This service is gated by feature flags. With the flags off it is a
 * complete no-op and performs ZERO database writes.
 *
 * No-fake: loyalty points are BiKuBe benefits only. Never a payment,
 * never transferable, never mixed with worker rewards.
 */
class RewardTriggerService
{
    public function __construct(
        private RewardBonusService $bonus,
    ) {}

    /**
     * Master switch. When false, every trigger is a no-op.
     */
    private function triggersActive(): bool
    {
        return (bool) Config::get('rewards.auto_triggers_enabled', false);
    }

    /**
     * Build a deterministic idempotency key for a trigger event.
     */
    public function idempotencyKey(string $event, int|string $sourceId, string $role): string
    {
        return "{$event}:{$sourceId}:{$role}";
    }

    /**
     * Find one active campaign by type (used by referral trigger).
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
                $q->whereNull('max_uses')->orWhereColumn('uses_count', '<', 'max_uses');
            })
            ->first();
    }

    /**
     * Already-granted check: a referral-qualified bonus for this referral
     * already exists (by trigger + referral_id in metadata). Prevents
     * double-crediting when markQualified fires more than once.
     */
    private function alreadyGranted(string $idempotencyKey): bool
    {
        return RewardUserBonus::query()
            ->whereJsonContains('metadata->idempotency_key', $idempotencyKey)
            ->exists();
    }

    /**
     * Resolve the actor user for the auto-grant. Prefers an explicit actor,
     * otherwise falls back to the first owner (system-level grant).
     */
    private function systemActor(): User
    {
        return User::whereHas('roles', fn ($q) => $q->where('name', 'owner'))->first()
            ?? User::orderBy('id')->firstOrFail();
    }

    private function skipped(string $reason, ?RewardReferral $referral, ?int $campaignId, ?int $referrerId, string $key, int $points): array
    {
        return [
            'status' => 'skipped',
            'trigger' => 'referral_qualified',
            'reason' => $reason,
            'referral_id' => $referral->id,
            'campaign_id' => $campaignId,
            'user_id' => $referrerId,
            'points_granted' => $points,
            'idempotency_key' => $key,
        ];
    }

    /**
     * Referral qualified trigger (R3F-C).
     *
     * Grants loyalty points to the REFERRED-BY user (referrer) only, after the
     * referral is qualified, when all feature flags + an active campaign pass.
     * The referred user is NOT credited here (deferred).
     *
     * Idempotent: repeated calls for the same referral are skipped.
     * Never throws into the caller — failures are logged without secrets.
     */
    public function onReferralQualified(RewardReferral $referral, ?User $actor = null): array
    {
        $key = $this->idempotencyKey('referral-qualified', $referral->id, 'referrer');

        if (! $this->triggersActive()) {
            return $this->skipped('disabled_by_feature_flag', $referral, null, $referral->referrer_user_id, $key, 0);
        }
        if (! Config::get('rewards.referral_points_enabled', false)) {
            return $this->skipped('referral_points_disabled', $referral, null, $referral->referrer_user_id, $key, 0);
        }
        if ($referral->status !== 'qualified') {
            return $this->skipped('referral_not_qualified', $referral, null, $referral->referrer_user_id, $key, 0);
        }
        // idempotency: already granted?
        if ($this->alreadyGranted($key)) {
            return $this->skipped('already_granted', $referral, null, $referral->referrer_user_id, $key, 0);
        }

        $campaign = $this->activeCampaign('referral_qualified');
        if (! $campaign) {
            return $this->skipped('no_active_campaign', $referral, null, $referral->referrer_user_id, $key, 0);
        }
        if ((int) $campaign->points_value <= 0) {
            return $this->skipped('invalid_campaign_points', $referral, $campaign->id, $referral->referrer_user_id, $key, 0);
        }

        try {
            $referrer = $referral->referrer;
            if (! $referrer) {
                return $this->skipped('no_referrer', $referral, $campaign->id, null, $key, 0);
            }

            $admin = $actor ?? $this->systemActor();
            $points = (int) $campaign->points_value;

            $bonus = $this->bonus->assignManualBonus(
                $referrer,
                $points,
                $admin,
                'Referral qualified reward',
                [
                    'trigger' => 'referral_qualified',
                    'referral_id' => $referral->id,
                    'referral_code_id' => $referral->referral_code_id,
                    'campaign_id' => $campaign->id,
                    'idempotency_key' => $key,
                ]
            );
            $this->bonus->approveBonus($bonus, $admin);
            $this->bonus->applyBonusToLoyalty($bonus, $admin);

            return [
                'status' => 'granted',
                'trigger' => 'referral_qualified',
                'reason' => 'granted',
                'referral_id' => $referral->id,
                'campaign_id' => $campaign->id,
                'user_id' => $referrer->id,
                'points_granted' => $points,
                'idempotency_key' => $key,
            ];
        } catch (\Throwable $e) {
            Log::warning('R3F referral trigger failed (non-blocking): '.$e->getMessage(), [
                'referral_id' => $referral->id,
                'trigger' => 'referral_qualified',
            ]);

            return [
                'status' => 'error',
                'trigger' => 'referral_qualified',
                'reason' => 'exception: '.class_basename($e),
                'referral_id' => $referral->id,
                'campaign_id' => $campaign->id ?? null,
                'user_id' => $referral->referrer_user_id,
                'points_granted' => 0,
                'idempotency_key' => $key,
            ];
        }
    }

    /**
     * Coupon redeemed trigger (skeleton, disabled). R3F-E — not implemented.
     */
    public function onCouponRedeemed(RewardCouponRedemption $redemption): void
    {
        if (! $this->triggersActive()) {
            return;
        }
        if (! Config::get('rewards.coupon_points_enabled', false)) {
            return;
        }
        // R3F-E: not implemented.
    }

    /**
     * Order-specific skipped response (no referral object available).
     */
    private function skippedOrder(string $reason, ?int $orderId, ?int $campaignId, string $key): array
    {
        return [
            'status' => 'skipped',
            'trigger' => 'order_completed',
            'reason' => $reason,
            'order_id' => $orderId,
            'customer_user_id' => null,
            'campaign_id' => $campaignId,
            'points_granted' => 0,
            'idempotency_key' => $key,
        ];
    }

    /**
     * Order completed trigger (R3F-D) — grants loyalty points to the CUSTOMER
     * only, after the customer has accepted the completion proof.
     *
     * Attach point: OrderCompletionService::acceptByCustomer() — fired only
     * after proof status becomes 'accepted' (true customer confirmation).
     *
     * Safety:
     *  - fully gated by feature flags (no-op when off, zero DB writes)
     *  - requires an accepted completion proof for the order
     *  - grants ONLY to the customer (order.customer_id)
     *  - worker is NEVER credited
     *  - no payment / payout / dispatch / wallet coupling
     *  - idempotent per order/customer via metadata key
     */
    public function onOrderCompleted(Order $order, ?User $customer = null): array
    {
        $key = $this->idempotencyKey('order-completed', $order->id, 'customer');

        // 1. master switch
        if (! $this->triggersActive()) {
            return $this->skippedOrder('disabled_by_feature_flag', $order->id, null, $key);
        }

        // 2. order-points flag
        if (! Config::get('rewards.order_points_enabled', false)) {
            return $this->skippedOrder('order_points_disabled', $order->id, null, $key);
        }

        // 3. must be truly customer-confirmed (accepted completion proof exists)
        $accepted = $order->completionProofs()->where('status', 'accepted')->exists();
        if (! $accepted) {
            return $this->skippedOrder('order_not_completed', $order->id, null, $key);
        }

        // idempotency: already granted for this order/customer?
        if ($this->alreadyGranted($key)) {
            return $this->skippedOrder('already_granted', $order->id, null, $key);
        }
        // 4. active campaign
        $campaign = $this->activeCampaign('order_completed');
        if (! $campaign) {
            return $this->skippedOrder('no_active_campaign', $order->id, null, $key);
        }

        // 5. valid points
        if ($campaign->points_value <= 0) {
            return $this->skippedOrder('invalid_campaign_points', $order->id, $campaign->id, $key);
        }

        // resolve customer (order.customer_id)
        $customer = $customer ?? User::find($order->customer_id);
        if (! $customer) {
            return $this->skippedOrder('no_customer', $order->id, $campaign->id, $key);
        }

        // 6. grant through RewardBonusService only
        $points = (int) $campaign->points_value;
        try {
            $bonus = $this->bonus->assignManualBonus(
                $customer,
                $points,
                $this->systemActor(),
                'Order completed reward',
                [
                    'trigger' => 'order_completed',
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'idempotency_key' => $key,
                    'test_run' => null,
                ]
            );
            $this->bonus->approveBonus($bonus, $this->systemActor());
            $this->bonus->applyBonusToLoyalty($bonus, $this->systemActor());

            return [
                'status' => 'granted',
                'trigger' => 'order_completed',
                'reason' => 'granted',
                'order_id' => $order->id,
                'customer_user_id' => $customer->id,
                'campaign_id' => $campaign->id,
                'points_granted' => $points,
                'idempotency_key' => $key,
            ];
        } catch (\Throwable $e) {
            Log::warning('R3F order trigger failed (non-blocking): '.$e->getMessage(), [
                'order_id' => $order->id,
                'trigger' => 'order_completed',
            ]);

            return [
                'status' => 'error',
                'trigger' => 'order_completed',
                'reason' => 'exception: '.class_basename($e),
                'order_id' => $order->id,
                'customer_user_id' => $customer->id,
                'campaign_id' => $campaign->id ?? null,
                'points_granted' => 0,
                'idempotency_key' => $key,
            ];
        }
    }
}
