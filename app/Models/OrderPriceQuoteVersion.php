<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPriceQuoteVersion extends Model
{
    public $timestamps = false;

    protected $fillable = ['order_price_quote_id', 'order_id', 'version_number', 'snapshot', 'change_reason', 'created_by_id', 'created_at'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'created_at' => 'datetime'];
    }

    public function quote(): BelongsTo { return $this->belongsTo(OrderPriceQuote::class, 'order_price_quote_id'); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by_id'); }
}
