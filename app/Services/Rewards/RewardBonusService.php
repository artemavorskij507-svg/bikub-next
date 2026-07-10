<?php

declare(strict_types=1);

namespace App\Services\Rewards;

use App\Models\RewardBonusCampaign;
use App\Models\RewardUserBonus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * R3B — Bonus campaign + user bonus service (MANUAL only for now).
 *
 * No-fake rules:
 *  - Bonuses grant loyalty POINTS (benefit units), never money.
 *  - No automatic triggers in R3B. assignManualBonus / approveBonus are
 *    explicit admin actions only.
 *  - Applying a bonus credits points EXCLUSIVELY through RewardLoyaltyService.
 *    This service never updates RewardLoyaltyBalance directly.
 *  - No payment mutations.
 */
class RewardBonusService
{
    public function __construct(
        protected RewardLoyaltyService $loyalty
    ) {}

    /**
     * Create a bonus campaign. Manual/admin only. Reward is points_value.
     */
    public function createCampaign(array $data, User $admin): RewardBonusCampaign
    {
        $data['created_by'] = $admin->id;
        $data['status'] ??= 'draft';
        $data['reward_type'] ??= 'points';

        return DB::transaction(function () use ($data) {
            return RewardBonusCampaign::create($data);
        });
    }

    /**
     * Activate a validated draft or paused campaign.
     */
    public function activateCampaign(RewardBonusCampaign $campaign, User $admin): void
    {
        if (! $admin->hasAnyRole(['owner', 'admin'])) {
            throw new \RuntimeException('Only owner/admin may activate a reward campaign.');
        }
        if (! in_array($campaign->status, ['draft', 'paused'], true)) {
            throw new \RuntimeException('Campaign must be draft or paused before activation.');
        }
        if ((int) $campaign->points_value <= 0) {
            throw new \RuntimeException('Campaign points must be greater than zero.');
        }
        if ($campaign->ends_at && $campaign->ends_at->isPast()) {
            throw new \RuntimeException('Campaign end date is in the past.');
        }
        if ($campaign->max_uses !== null && $campaign->uses_count >= $campaign->max_uses) {
            throw new \RuntimeException('Campaign usage limit has been reached.');
        }

        $campaign->update(['status' => 'active']);
    }

    /**
     * Pause an active campaign.
     */
    public function pauseCampaign(RewardBonusCampaign $campaign, User $admin): void
    {
        if ($campaign->status !== 'active') {
            return;
        }
        $campaign->update(['status' => 'paused']);
    }

    /**
     * Resume a paused campaign.
     */
    public function resumeCampaign(RewardBonusCampaign $campaign, User $admin): void
    {
        if ($campaign->status !== 'paused') {
            return;
        }
        $campaign->update(['status' => 'active']);
    }

    /**
     * Manually assign a bonus (points) to a user. Starts as 'pending'.
     * No points are credited yet.
     */
    public function assignManualBonus(
        User $user,
        int $points,
        User $admin,
        ?string $reason = null,
        array $metadata = []
    ): RewardUserBonus {
        if ($points <= 0) {
            throw new \InvalidArgumentException('Bonus points must be positive.');
        }

        return DB::transaction(function () use ($user, $points, $admin, $reason, $metadata) {
            return RewardUserBonus::create([
                'user_id' => $user->id,
                'reward_bonus_campaign_id' => null,
                'status' => 'pending',
                'points_value' => $points,
                'reason' => $reason,
                'metadata' => $metadata,
            ]);
        });
    }

    /**
     * Approve a pending bonus. Marks approved; still not applied to points.
     */
    public function approveBonus(RewardUserBonus $bonus, User $admin): void
    {
        if ($bonus->status !== 'pending') {
            throw new \DomainException('Only pending bonuses can be approved.');
        }

        $bonus->update([
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
    }

    /**
     * Apply an approved bonus to the user's loyalty balance via
     * RewardLoyaltyService. Idempotent: an already-applied bonus is skipped.
     */
    public function applyBonusToLoyalty(RewardUserBonus $bonus, ?User $admin = null): void
    {
        if ($bonus->status === 'applied') {
            return;
        }
        if ($bonus->status !== 'approved') {
            throw new \DomainException('Bonus must be approved before it can be applied.');
        }

        DB::transaction(function () use ($bonus, $admin) {
            $this->loyalty->creditPoints($bonus->user, (int) $bonus->points_value, [
                'source_type' => 'bonus',
                'source_id' => $bonus->id,
                'created_by' => $admin?->id ?? $bonus->approved_by,
                'reason' => $bonus->reason ?? 'bonus applied',
                'idempotency_key' => 'bonus:' . $bonus->id,
                'metadata' => ['bonus_uuid' => $bonus->uuid],
            ]);

            $bonus->update([
                'status' => 'applied',
                'applied_at' => now(),
            ]);
        });
    }

    /**
     * Revoke a bonus. If already applied, the points are pulled back via
     * RewardLoyaltyService (never direct balance update).
     */
    public function revokeBonus(RewardUserBonus $bonus, User $admin, ?string $reason = null): void
    {
        if (in_array($bonus->status, ['revoked', 'expired'], true)) {
            return;
        }

        DB::transaction(function () use ($bonus, $admin, $reason) {
            if ($bonus->status === 'applied') {
                $this->loyalty->debitPoints($bonus->user, (int) $bonus->points_value, [
                    'source_type' => 'bonus',
                    'source_id' => $bonus->id,
                    'created_by' => $admin->id,
                    'reason' => $reason ?? 'bonus revoked',
                    'idempotency_key' => 'bonus-revoke:' . $bonus->id,
                    'metadata' => ['bonus_uuid' => $bonus->uuid],
                ]);
            }

            $bonus->update([
                'status' => 'revoked',
                'revoked_at' => now(),
                'reason' => $reason ?? $bonus->reason,
            ]);
        });
    }

    /**
     * Expire a bonus (not applied). No points movement.
     */
    public function expireBonus(RewardUserBonus $bonus, User $admin): void
    {
        if (! in_array($bonus->status, ['pending', 'approved'], true)) {
            return;
        }

        $bonus->update(['status' => 'expired']);
    }
}
