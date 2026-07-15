<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stage D (TREK continuation): manual quote version history.
 *
 * Deliberately additive, not a restructure. OrderPriceQuote is read by 35
 * files across the finance/dispatch/rewards domain, all of which assume the
 * single "latest by created_at" row is the canonical current quote -
 * changing that row's create-vs-update semantics would be a real risk to
 * live financial data with no way to audit every call site in the time
 * available. Instead this mirrors the exact pattern already used for
 * completion proofs, billing documents, and worker settlements in this
 * codebase (OrderCompletionProofEvent, BillingDocumentEvent,
 * WorkerSettlementEvent): a snapshot log alongside the live row, not a
 * replacement for it. ManualQuoteService::prepare() still updates the live
 * order_price_quotes row exactly as before for every existing caller; the
 * only new behaviour is that a full snapshot of the row is saved here
 * immediately before each such update.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_price_quote_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_price_quote_id')->constrained('order_price_quotes')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->json('snapshot');
            $table->text('change_reason')->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['order_price_quote_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_price_quote_versions');
    }
};
