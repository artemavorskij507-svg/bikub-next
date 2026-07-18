<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Customer-owned store discount / loyalty card (e.g. Rema 1000, Coop, KIWI).
 *
 * SAFETY: This is a personal card vault for the CUSTOMER only. BiKuBe never
 * applies a third-party store discount to its own order quote, never acts as
 * the merchant of another retailer, and never represents that a store discount
 * was applied by BiKuBe. The card is shown to the customer so they can present
 * it to the store or courier themselves.
 */
class CustomerDiscountCard extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = [
        'user_id',
        'store_name',
        'card_label',
        'card_number',
        'barcode',
        'note',
        'is_test_fixture',
    ];

    protected $casts = [
        'is_test_fixture' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_test_fixture', false);
    }
}
