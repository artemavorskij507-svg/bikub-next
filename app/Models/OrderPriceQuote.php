<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPriceQuote extends Model
{
    protected $fillable = [
        'order_id',
        'quote_number',
        'status',
        'currency',
        'subtotal',
        'fees_total',
        'discounts_total',
        'tax_total',
        'total',
        'breakdown',
        'calculation_inputs',
        'canonical_allocation',
        'canonical_allocation_version',
        'expires_at',
        'accepted_at',
        'accepted_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'fees_total' => 'decimal:2',
            'discounts_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'breakdown' => 'array',
            'calculation_inputs' => 'array',
            'canonical_allocation' => 'array',
            'canonical_allocation_version' => 'string',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'accepted_by_user_id' => 'integer',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function acceptedBy(): BelongsTo { return $this->belongsTo(User::class, 'accepted_by_user_id'); }
    public function billingDocuments() { return $this->hasMany(BillingDocument::class); }
    public function versions() { return $this->hasMany(OrderPriceQuoteVersion::class, 'order_price_quote_id')->orderByDesc('version_number'); }
}
