<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Finance\SnapshotDomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class OrderPriceQuoteAllocationSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'order_id',
        'order_price_quote_id',
        'order_price_quote_version_id',
        'accepted_by_user_id',
        'accepted_at',
        'calculation_version',
        'canonical_lines',
        'gross_bikube_eligible_ore',
        'internal_discount_ore',
        'points_redemption_ore',
        'eligible_bikube_owned_amount_ore',
        'quote_subtotal_ore',
        'quote_fees_ore',
        'quote_discounts_ore',
        'quote_tax_ore',
        'quote_total_ore',
        'checksum',
        'source',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'canonical_lines' => 'array',
            'metadata' => 'array',
            'gross_bikube_eligible_ore' => 'integer',
            'internal_discount_ore' => 'integer',
            'points_redemption_ore' => 'integer',
            'eligible_bikube_owned_amount_ore' => 'integer',
            'quote_subtotal_ore' => 'integer',
            'quote_fees_ore' => 'integer',
            'quote_discounts_ore' => 'integer',
            'quote_tax_ore' => 'integer',
            'quote_total_ore' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new SnapshotDomainException('snapshot_immutable', 'Accepted quote allocation snapshots cannot be updated.'));
        static::deleting(fn () => throw new SnapshotDomainException('snapshot_immutable', 'Accepted quote allocation snapshots cannot be deleted.'));
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function quote(): BelongsTo { return $this->belongsTo(OrderPriceQuote::class, 'order_price_quote_id'); }
    public function acceptedBy(): BelongsTo { return $this->belongsTo(User::class, 'accepted_by_user_id'); }
    public function quoteVersion(): BelongsTo { return $this->belongsTo(OrderPriceQuoteVersion::class, 'order_price_quote_version_id'); }
}
