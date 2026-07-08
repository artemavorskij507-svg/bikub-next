<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardCoupon;
use App\Models\RewardCouponRedemption;
use App\Models\RewardStorePartner;
use App\Models\User;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\PngImageBackEnd;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use Illuminate\Support\Str;

/**
 * RewardCouponService — issue / QR / validate / redeem BiKuBe coupons.
 *
 * No-fake hard rules enforced here:
 * - Coupons are pilot BENEFITS only. Never cash, never NOK balance,
 *   never withdrawable, never a payout.
 * - redeemCoupon performs NO payment / payout / wallet / bonus mutation.
 * - Redemption is atomic, one-time, idempotent-safe.
 *
 * In R2A the public redemption route is READ-ONLY (partner auth not ready).
 * redeemCoupon() is prepared for R2B but not triggered from R2A UI.
 */
class RewardCouponService
{
    public const CODE_PREFIX = 'BKC-';

    public function issueCoupon(array $data): RewardCoupon
    {
        $code = $data['code'] ?? $this->generateCode();

        return RewardCoupon::create([
            'uuid' => Str::uuid()->toString(),
            'code' => $code,
            'title' => $data['title'] ?? 'BiKuBe benefit',
            'description' => $data['description'] ?? null,
            'type' => $data['type'] ?? 'pilot',
            'value' => $data['value'] ?? null,
            'currency' => $data['currency'] ?? null, // null = benefit unit, NOT NOK
            'status' => $data['status'] ?? 'draft',
            'user_id' => $data['user_id'] ?? null,
            'store_partner_id' => $data['store_partner_id'] ?? null,
            'issued_by' => $data['issued_by'] ?? null,
            'max_uses' => $data['max_uses'] ?? 1,
            'uses_count' => 0,
            'expires_at' => $data['expires_at'] ?? null,
            'terms' => $data['terms'] ?? null,
            'qr_payload' => null,
            'metadata' => $data['metadata'] ?? null,
        ]);
    }

    public function generateCode(): string
    {
        do {
            $code = self::CODE_PREFIX.strtoupper(Str::random(8));
        } while (RewardCoupon::where('code', $code)->exists());

        return $code;
    }

    /**
     * Build the QR payload. Contains ONLY non-sensitive benefit identifiers.
     * Never includes money, payout, or balance.
     */
    public function generateQrPayload(RewardCoupon $coupon): array
    {
        $payload = [
            'v' => 1,
            'kind' => 'bikube_coupon',
            'uuid' => $coupon->uuid,
            'code' => $coupon->code,
            'type' => $coupon->type,
            'title' => $coupon->title,
            'expires_at' => $coupon->expires_at?->toIso8601String(),
        ];

        if ($coupon->qr_payload === null) {
            $coupon->qr_payload = $payload;
            $coupon->saveQuietly();
        }

        return $payload;
    }

    public function generateQrSvg(RewardCoupon $coupon): string
    {
        $payload = json_encode($this->generateQrPayload($coupon));

        $renderer = new ImageRenderer(
            new RendererStyle(240, 2),
            new SvgImageBackEnd()
        );

        return $renderer->render((new Encoder)->encode($payload, ErrorCorrectionLevel::L()));
    }

    public function generateQrPng(RewardCoupon $coupon): string
    {
        $payload = json_encode($this->generateQrPayload($coupon));

        $renderer = new ImageRenderer(
            new RendererStyle(240, 2),
            new PngImageBackEnd()
        );

        return $renderer->render((new Encoder)->encode($payload, ErrorCorrectionLevel::L()));
    }

    /**
     * Returns [coupon, reason] — coupon null when invalid.
     */
    public function validateCoupon(string $codeOrUuid): array
    {
        // Safe lookup: never pass a non-uuid string into the uuid column
        // (Postgres throws "invalid input syntax for type uuid").
        $coupon = RewardCoupon::where('code', $codeOrUuid)->first();
        if (! $coupon && Str::isUuid($codeOrUuid)) {
            $coupon = RewardCoupon::where('uuid', $codeOrUuid)->first();
        }

        if (! $coupon) {
            return [null, 'not_found'];
        }

        if ($coupon->status === 'revoked') {
            return [$coupon, 'revoked'];
        }

        if ($coupon->status === 'expired') {
            return [$coupon, 'expired'];
        }

        if ($coupon->status === 'redeemed') {
            return [$coupon, 'already_redeemed'];
        }

        if ($coupon->status !== 'active') {
            return [$coupon, 'not_active'];
        }

        if ($coupon->expires_at && $coupon->expires_at->isPast()) {
            return [$coupon, 'expired'];
        }

        if ($coupon->uses_count >= $coupon->max_uses) {
            return [$coupon, 'max_uses_reached'];
        }

        return [$coupon, 'valid'];
    }

    /**
     * Atomic one-time redemption. Prepared for R2B.
     * Performs NO payment / payout / wallet / bonus mutation.
     */
    public function redeemCoupon(
        string $codeOrUuid,
        ?RewardStorePartner $partner = null,
        ?User $actor = null,
        array $context = []
    ): array {
        // Safe lookup: never pass a non-uuid string into the uuid column.
        $coupon = RewardCoupon::where('code', $codeOrUuid)->lockForUpdate()->first();
        if (! $coupon && Str::isUuid($codeOrUuid)) {
            $coupon = RewardCoupon::where('uuid', $codeOrUuid)->lockForUpdate()->first();
        }

        if (! $coupon) {
            return ['ok' => false, 'reason' => 'not_found'];
        }

        $reason = null;
        if ($coupon->status === 'revoked') {
            $reason = 'revoked';
        } elseif ($coupon->status === 'redeemed') {
            $reason = 'already_redeemed';
        } elseif ($coupon->status === 'expired') {
            $reason = 'expired';
        } elseif ($coupon->status !== 'active') {
            $reason = 'not_active';
        } elseif ($coupon->expires_at && $coupon->expires_at->isPast()) {
            $reason = 'expired';
        } elseif ($coupon->uses_count >= $coupon->max_uses) {
            $reason = 'max_uses_reached';
        }

        if ($reason) {
            $this->recordRedemption($coupon, $partner, $actor, 'rejected', $reason, $context);

            return ['ok' => false, 'reason' => $reason, 'coupon' => $coupon];
        }

        $coupon->status = 'redeemed';
        $coupon->redeemed_at = now();
        $coupon->redeemed_by = $actor?->id;
        $coupon->uses_count = $coupon->uses_count + 1;
        $coupon->saveQuietly();

        $this->recordRedemption($coupon, $partner, $actor, 'accepted', null, $context);

        return ['ok' => true, 'coupon' => $coupon];
    }

    protected function recordRedemption(
        RewardCoupon $coupon,
        ?RewardStorePartner $partner,
        ?User $actor,
        string $status,
        ?string $reason,
        array $context
    ): void {
        RewardCouponRedemption::create([
            'coupon_id' => $coupon->id,
            'store_partner_id' => $partner?->id,
            'redeemed_by' => $actor?->id,
            'status' => $status,
            'reason' => $reason,
            'request_fingerprint' => $context['fingerprint'] ?? null,
            'metadata' => $context,
        ]);
    }

    public function revokeCoupon(RewardCoupon $coupon, ?string $reason = null): void
    {
        $coupon->status = 'revoked';
        $coupon->fraud_flags = array_merge($coupon->fraud_flags ?? [], [
            'revoked_at' => now()->toIso8601String(),
            'reason' => $reason,
        ]);
        $coupon->saveQuietly();
    }

    public function expireCoupon(RewardCoupon $coupon): void
    {
        if ($coupon->status === 'active') {
            $coupon->status = 'expired';
            $coupon->saveQuietly();
        }
    }
}
