<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R3B — Immutable reward point ledger entry.
 *
 * Every loyalty points mutation writes exactly one row here. Rows are never
 * updated or deleted. `points_delta` is signed; `balance_after` is a snapshot.
 * `idempotency_key` (unique) prevents duplicate credits.
 *
 * No-fake: no monetary columns.
 */
class RewardPointLedger extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'reward_point_ledger';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'entry_type',
        'points_delta',
        'balance_after',
        'source_type',
        'source_id',
        'created_by',
        'reason',
        'idempotency_key',
        'metadata',
    ];

    protected $casts = [
        'points_delta' => 'integer',
        'balance_after' => 'integer',
        'source_id' => 'integer',
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
