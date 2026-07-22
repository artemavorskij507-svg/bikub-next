<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardCompletedOrderGrant;
use App\Models\RewardGrantReversal;
use App\Models\RewardLoyaltyBalance;
use App\Models\RewardPointRedemption;
use App\Models\RewardProgramPolicyVersion;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/** Customer-owned, read-only projection of policy-driven reward points. */
final class CustomerRewardsReadModel
{
    public function forUser(User $user): array
    {
        $balance = RewardLoyaltyBalance::query()->where('user_id', $user->id)->first();
        $grants = Schema::hasTable('reward_completed_order_grants')
            ? RewardCompletedOrderGrant::query()
                ->where('user_id', $user->id)
                ->with('order:id,order_number')
                ->latest('id')->limit(50)->get()
            : collect();
        $availableExpiring = $grants->where('state', RewardCompletedOrderGrant::STATE_AVAILABLE)
            ->filter(fn ($grant) => $grant->expires_at !== null && $grant->expires_at->isFuture());
        $nextExpiry = $availableExpiring->min('expires_at');
        $policy = RewardProgramPolicyVersion::query()->where('state', 'active')
            ->where(fn ($query) => $query->whereNull('effective_from')->orWhere('effective_from', '<=', now()))
            ->orderByDesc('effective_from')->orderByDesc('id')->first();
        $rules = is_array($policy?->rules) ? $policy->rules : [];

        $orderNumbers = $grants->pluck('order.order_number', 'order_id');
        $redemptions = Schema::hasTable('reward_point_redemption_allocations')
            && Schema::hasTable('reward_completed_order_grants')
            ? RewardPointRedemption::query()
                ->where('user_id', $user->id)
                ->with('allocations.grant:id,uuid,user_id,order_id')
                ->latest('id')->limit(50)->get()
            : collect();
        $reversals = Schema::hasTable('reward_grant_reversals')
            ? RewardGrantReversal::query()
                ->where('user_id', $user->id)
                ->latest('id')->limit(50)->get()
            : collect();
        $grantOrderIds = $grants->pluck('order_id', 'id');

        return [
            'capabilities' => [
                'policy' => [
                    'program' => ($rules['program_enabled'] ?? false) === true,
                    'earning' => ($rules['earning_enabled'] ?? false) === true,
                    'redemption' => ($rules['redemption_enabled'] ?? false) === true,
                    'referrals' => ($rules['referrals_enabled'] ?? false) === true,
                ],
                // Deliberately hard-gated until a separate production rollout approval.
                'customerRedemption' => false,
            ],
            'summary' => [
                'availablePoints' => (int) ($balance?->points_balance ?? 0),
                'pendingEarningPoints' => (int) $grants->whereIn('state', [RewardCompletedOrderGrant::STATE_PENDING, RewardCompletedOrderGrant::STATE_HELD])->sum('points_remaining'),
                'reservedRedemptionPoints' => (int) ($balance?->points_pending ?? 0),
                'expiringPoints' => (int) $availableExpiring->sum('points_remaining'),
                'nextExpiryAt' => $nextExpiry?->toIso8601String(),
                'debtPoints' => (int) ($balance?->points_debt ?? 0),
            ],
            'earningHistory' => $grants->map(fn ($grant) => [
                'id' => $grant->uuid,
                'orderNumber' => $grant->order?->order_number,
                'state' => $grant->state,
                'pointsAwarded' => (int) $grant->points_awarded,
                'pointsRemaining' => (int) $grant->points_remaining,
                'maturesAt' => $grant->matures_at?->toIso8601String(),
                'expiresAt' => $grant->expires_at?->toIso8601String(),
                'createdAt' => $grant->created_at?->toIso8601String(),
            ])->values(),
            'redemptionHistory' => $redemptions->map(fn ($redemption) => [
                'id' => $redemption->uuid,
                'orderNumber' => $orderNumbers->get($redemption->order_id),
                'status' => $redemption->status,
                'requestedPoints' => (int) ($redemption->requested_points ?? $redemption->points_cost),
                'allocatedPoints' => (int) ($redemption->allocated_points ?? 0),
                'allocations' => $redemption->allocations
                    ->filter(fn ($allocation) => (int) $allocation->grant?->user_id === (int) $user->id)
                    ->map(fn ($allocation) => ['grantId' => $allocation->grant?->uuid, 'points' => (int) $allocation->points_allocated, 'sequence' => (int) $allocation->sequence])->values(),
                'createdAt' => $redemption->created_at?->toIso8601String(),
            ])->values(),
            'reversalHistory' => $reversals->map(fn ($reversal) => [
                'id' => $reversal->id,
                'orderNumber' => $orderNumbers->get($grantOrderIds->get($reversal->reward_completed_order_grant_id)),
                'scope' => $reversal->scope,
                'pointsReversed' => (int) $reversal->points_reversed,
                'debtPointsCreated' => (int) $reversal->debt_created,
                'createdAt' => $reversal->created_at ? \Illuminate\Support\Carbon::parse($reversal->created_at)->toIso8601String() : null,
            ])->values(),
        ];
    }
}
