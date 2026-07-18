<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\{
    RewardBenefitEntitlement,
    RewardCoupon,
    RewardLoyaltyBalance,
    RewardPointLedger,
    RewardPointRedemption,
    RewardReferral,
    RewardReferralCode,
    RewardUserBonus,
};
use App\Services\Rewards\RewardPointRedemptionService;
use App\Services\Rewards\RewardReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Customer LK — JSON rewards surface for the single React SPA.
 *
 * Reads the existing, feature-flagged reward tables (no mutations here except
 * referral code creation, which is idempotent and owned by RewardReferralService).
 * All balances are read-only here; point/benefit mutations live in their services.
 *
 * No-fake rules:
 *  - Loyalty points are BiKuBe benefit units, NEVER money, NEVER transferable.
 *  - This controller never grants, credits, or debits points.
 */
final class AccountRewardsApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $capabilities = $this->capabilities();

        $balanceRow = RewardLoyaltyBalance::where('user_id', $user->id)->first();
        $balance = (int) ($balanceRow?->points_balance ?? 0);
        $pending = (int) ($balanceRow?->points_pending ?? 0);

        $ledger = RewardPointLedger::where('user_id', $user->id)
            ->latest()->limit(25)->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'type' => $row->entry_type,
                'delta' => (int) $row->points_delta,
                'reason' => $row->reason,
                'createdAt' => $row->created_at?->toIso8601String(),
            ]);

        $bonuses = RewardUserBonus::where('user_id', $user->id)
            ->latest()->limit(25)->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'points' => (int) $row->points_value,
                'status' => $row->status,
                'createdAt' => $row->created_at?->toIso8601String(),
            ]);

        $lifetime = [
            'earned' => (int) RewardPointLedger::where('user_id', $user->id)->where('entry_type', 'earn')->sum('points_delta'),
            'spent' => abs((int) RewardPointLedger::where('user_id', $user->id)->whereIn('entry_type', ['debit', 'spend'])->sum('points_delta')),
            'expired' => abs((int) RewardPointLedger::where('user_id', $user->id)->where('entry_type', 'expire')->sum('points_delta')),
        ];

        $referral = null;
        if ($capabilities['referrals']) {
            $code = app(RewardReferralService::class)->getOrCreateCodeForUser($user);
            $referral = [
                'code' => $code->code,
                'link' => url('/r/'.$code->code),
                'uses' => (int) $code->uses_count,
                'referees' => RewardReferral::where('referrer_user_id', $user->id)
                    ->latest()->limit(10)->get()
                    ->map(fn ($r) => [
                        'id' => $r->id,
                        'status' => $r->status,
                        'createdAt' => $r->created_at?->toIso8601String(),
                    ]),
            ];
        }

        $coupons = $capabilities['coupons']
            ? RewardCoupon::query()->with(['storePartner'])->where('user_id', $user->id)
                ->orderByRaw("case when status = 'active' then 0 when status = 'redeemed' then 1 else 2 end")
                ->latest('updated_at')->limit(25)->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'uuid' => $c->uuid,
                    'title' => $c->title,
                    'store' => $c->storePartner?->name,
                    'status' => $c->status,
                    'expiresAt' => $c->expires_at?->toIso8601String(),
                ])
            : [];

        $benefits = null;
        if ($capabilities['benefits']) {
            /** @var RewardPointRedemptionService $service */
            $service = app(RewardPointRedemptionService::class);
            $benefits = [
                'activated' => (bool) config('reward_benefits.activation_enabled', false),
                'catalog' => collect($service->catalog())->map(fn ($policy, $key) => [
                    'key' => $key,
                    'name' => $policy['name'] ?? $key,
                    'pointsCost' => (int) ($policy['points_cost'] ?? 0),
                    'kind' => $policy['kind'] ?? null,
                    'percentageBps' => $policy['percentage_bps'] ?? null,
                    'amountOre' => $policy['amount_ore'] ?? null,
                    'capOre' => $policy['cap_ore'] ?? null,
                ])->values(),
                'balance' => $balance,
                'entitlements' => RewardBenefitEntitlement::where('user_id', $user->id)->latest()->limit(10)->get()
                    ->map(fn ($e) => ['id' => $e->id, 'benefitKey' => $e->benefit_key, 'status' => $e->status, 'createdAt' => $e->created_at?->toIso8601String()]),
            ];
        }

        return $this->data([
            'capabilities' => $capabilities,
            'balance' => $balance,
            'pending' => $pending,
            'total' => $balance + $pending,
            'lifetime' => $lifetime,
            'ledger' => $ledger,
            'bonuses' => $bonuses,
            'referral' => $referral,
            'coupons' => $coupons,
            'benefits' => $benefits,
            'disclaimers' => [
                'loyalty' => config('rewards.loyalty_disclaimer'),
                'referral' => config('rewards.no_fake_disclaimer'),
                'coupon' => config('rewards.coupon_disclaimer'),
            ],
        ]);
    }

    /** Thin read-only capabilities mirror of config('rewards'). */
    private function capabilities(): array
    {
        return [
            'referrals' => (bool) config('rewards.referrals_enabled', false),
            'coupons' => (bool) config('rewards.coupon_qr_enabled', false),
            'benefits' => (bool) config('rewards.bonus_enabled', false) || (bool) config('rewards.loyalty_enabled', false),
            'loyalty' => (bool) config('rewards.loyalty_enabled', false),
            'bonus' => (bool) config('rewards.bonus_enabled', false),
        ];
    }

    private function data(array $payload): JsonResponse
    {
        return response()->json(['data' => $payload]);
    }
}
