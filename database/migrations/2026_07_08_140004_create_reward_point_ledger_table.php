<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R3B — Immutable reward point ledger.
     *
     * Every loyalty points mutation (earn/spend/expire/revoke/adjust) writes
     * exactly one immutable row here, with a signed `points_delta` and a
     * `balance_after` snapshot. No updates, no deletes — this is the audit
     * spine. `idempotency_key` is unique to prevent duplicate credits.
     *
     * No-fake: no monetary columns. `points_delta`
     * is benefit units only.
     */
    public function up(): void
    {
        Schema::create('reward_point_ledger', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('entry_type'); // earn|spend|expire|revoke|adjust

            $table->integer('points_delta'); // signed; negative for spend/expire/revoke
            $table->unsignedInteger('balance_after'); // snapshot after mutation

            $table->string('source_type')->nullable(); // campaign|bonus|referral|coupon|order|manual|adjust
            $table->unsignedBigInteger('source_id')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('reason')->nullable();

            $table->string('idempotency_key')->unique()->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('entry_type');
            $table->index('source_type');
            $table->index('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_point_ledger');
    }
};
