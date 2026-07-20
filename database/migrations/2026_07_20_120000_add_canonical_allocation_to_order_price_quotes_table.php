<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive persistence for the explicit trusted canonical allocation of a
 * supported V1 manual quote.
 *
 * - canonical_allocation: json, nullable. Stores the final resolved canonical
 *   charge lines (each satisfying CanonicalQuoteChargeAllocator) plus version
 *   and a stored checksum. NULL means the quote is legacy/untyped and must
 *   fail closed at acceptance (no inference from free-form breakdown).
 * - canonical_allocation_version: string, nullable. Calculation version of the
 *   persisted allocation.
 *
 * Historical rows remain NULL. No production data is modified by this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_price_quotes', function (Blueprint $table): void {
            $table->json('canonical_allocation')->nullable();
            $table->string('canonical_allocation_version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_price_quotes', function (Blueprint $table): void {
            $table->dropColumn(['canonical_allocation', 'canonical_allocation_version']);
        });
    }
};
