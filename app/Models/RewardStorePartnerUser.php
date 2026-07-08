<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * RewardStorePartnerUser — pivot linking a User to a RewardStorePartner.
 *
 * No-fake: this is only an access/role link. It grants NO money, NO payout,
 * NO wallet balance, and NO automatic redemption rights until R2C3 enforces
 * the partner-link check on the POST redeem route.
 */
class RewardStorePartnerUser extends Model
{
    protected $table = 'reward_store_partner_user';

    protected $fillable = [
        'reward_store_partner_id',
        'user_id',
        'role',   // owner | operator | viewer
        'status', // active | paused | revoked
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(RewardStorePartner::class, 'reward_store_partner_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function canOperate(): bool
    {
        return $this->isActive() && in_array($this->role, ['owner', 'operator'], true);
    }
}
