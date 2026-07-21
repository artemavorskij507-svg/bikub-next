<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Finance\SnapshotDomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * First-class completed-order earning grant / lot.
 *
 * One pending grant per order (deterministic earning_event_key). Created by
 * CompletedOrderGrantService from trusted order-completion truth.
 *
 * Origin fields are immutable after creation (the grant records the truth it
 * was earned under). Future lifecycle transitions (hold / available / expire /
 * reverse) mutate only the lifecycle-mutable fields and are a separate,
 * separately-approved slice. This model only guards origin immutability; it
 * does NOT implement any lifecycle operation.
 */
final class RewardCompletedOrderGrant extends Model
{
    use HasFactory;

    public $timestamps = true;

    protected $fillable = [
        'uuid',
        'user_id',
        'order_id',
        'accepted_quote_snapshot_id',
        'policy_version_id',
        'earning_event_key',
        'state',
        'points_awarded',
        'points_remaining',
        'points_redeemed',
        'points_expired',
        'points_reversed',
        'eligible_amount_ore',
        'matures_at',
        'expires_at',
        'held_at',
        'available_at',
        'expired_at',
        'reversed_at',
        'reversal_reason',
        'policy_snapshot',
        'eligibility_snapshot',
        'pending_ledger_id',
        'maturity_ledger_id',
        'terminal_ledger_id',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'points_awarded' => 'integer',
            'points_remaining' => 'integer',
            'points_redeemed' => 'integer',
            'points_expired' => 'integer',
            'points_reversed' => 'integer',
            'eligible_amount_ore' => 'integer',
            'matures_at' => 'datetime',
            'expires_at' => 'datetime',
            'held_at' => 'datetime',
            'available_at' => 'datetime',
            'expired_at' => 'datetime',
            'reversed_at' => 'datetime',
            'policy_snapshot' => 'array',
            'eligibility_snapshot' => 'array',
        ];
    }

    public const string STATE_PENDING = 'pending';
    public const string STATE_HELD = 'held';
    public const string STATE_AVAILABLE = 'available';
    public const string STATE_EXPIRED = 'expired';
    public const string STATE_REVERSED = 'reversed';

    /**
     * Origin fields frozen at creation. A future lifecycle service may change
     * state / lot counters / ledger links / reversal metadata, but never these.
     */
    public const array IMMUTABLE_ORIGIN_FIELDS = [
        'uuid',
        'user_id',
        'order_id',
        'accepted_quote_snapshot_id',
        'policy_version_id',
        'earning_event_key',
        'points_awarded',
        'eligible_amount_ore',
        'matures_at',
        'expires_at',
        'policy_snapshot',
        'eligibility_snapshot',
        'created_at',
    ];

    public static function earningEventKey(int $orderId): string
    {
        return 'completed-order:' . $orderId;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function acceptedQuoteSnapshot(): BelongsTo
    {
        return $this->belongsTo(OrderPriceQuoteAllocationSnapshot::class, 'accepted_quote_snapshot_id');
    }

    public function policyVersion(): BelongsTo
    {
        return $this->belongsTo(RewardProgramPolicyVersion::class, 'policy_version_id');
    }

    public function pendingLedger(): BelongsTo
    {
        return $this->belongsTo(RewardPointLedger::class, 'pending_ledger_id');
    }

    public function maturityLedger(): BelongsTo
    {
        return $this->belongsTo(RewardPointLedger::class, 'maturity_ledger_id');
    }

    public function terminalLedger(): BelongsTo
    {
        return $this->belongsTo(RewardPointLedger::class, 'terminal_ledger_id');
    }

    /** A grant is "recorded" once it is persisted in pending state with its lot. */
    public function scopeRecorded(Builder $query): Builder
    {
        return $query->where('state', self::STATE_PENDING);
    }

    /**
     * Origin immutability guard.
     *
     * Rejects updates to frozen origin fields only. Lifecycle-mutable fields
     * (state, lot counters, held/available/expired/reversed timestamps,
     * reversal_reason, ledger links, updated_at) remain updatable so a future
     * lifecycle service can transition the grant without fighting this guard.
     */
    protected static function booted(): void
    {
        static::updating(function (self $grant): void {
            $dirty = array_keys($grant->getDirty());
            $violations = array_intersect($dirty, self::IMMUTABLE_ORIGIN_FIELDS);
            if ($violations !== []) {
                throw new SnapshotDomainException(
                    'grant_origin_immutable',
                    'Completed-order grant origin fields are immutable: ' . implode(', ', $violations)
                );
            }
        });
    }
}
