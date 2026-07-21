<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_completed_order_grants', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('accepted_quote_snapshot_id')
                ->constrained('order_price_quote_allocation_snapshots')
                ->cascadeOnDelete();
            $table->foreignId('policy_version_id')->constrained('reward_program_policy_versions')->cascadeOnDelete();

            // Deterministic one-grant-per-order identity.
            $table->string('earning_event_key')->unique();

            $table->string('state'); // pending | held | available | expired | reversed

            // Lot counters (integer points). Invariant:
            // points_remaining + points_redeemed + points_expired + points_reversed = points_awarded
            $table->unsignedInteger('points_awarded')->default(0);
            $table->unsignedInteger('points_remaining')->default(0);
            $table->unsignedInteger('points_redeemed')->default(0);
            $table->unsignedInteger('points_expired')->default(0);
            $table->unsignedInteger('points_reversed')->default(0);

            // Integer øre of the verified eligible amount at grant time.
            $table->bigInteger('eligible_amount_ore')->default(0);

            $table->timestamp('matures_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('available_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->text('reversal_reason')->nullable();

            // Immutable captures of the policy and eligibility truth at grant time.
            $table->jsonb('policy_snapshot')->nullable();
            $table->jsonb('eligibility_snapshot')->nullable();

            // Ledger linkage (nullable until the pending-ledger design is separately approved).
            $table->foreignId('pending_ledger_id')->nullable()->constrained('reward_point_ledger')->nullOnDelete();
            $table->foreignId('maturity_ledger_id')->nullable()->constrained('reward_point_ledger')->nullOnDelete();
            $table->foreignId('terminal_ledger_id')->nullable()->constrained('reward_point_ledger')->nullOnDelete();

            $table->timestamps();

            $table->index(['user_id', 'state']);
            $table->index(['order_id']);
        });

        // CHECK constraints are enforced only on PostgreSQL (the production DB).
        // SQLite is a test-only engine here and cannot add named CHECK constraints
        // after table creation; the unique earning_event_key index above is still
        // enforced on both engines. The lot-counter invariant + non-negative
        // counters + state set are PostgreSQL data-integrity guarantees.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE reward_completed_order_grants ADD CONSTRAINT grant_points_non_negative '
                . 'CHECK (points_awarded >= 0 AND points_remaining >= 0 AND points_redeemed >= 0 '
                . 'AND points_expired >= 0 AND points_reversed >= 0)'
            );
            DB::statement(
                'ALTER TABLE reward_completed_order_grants ADD CONSTRAINT grant_lot_invariant '
                . 'CHECK (points_remaining + points_redeemed + points_expired + points_reversed = points_awarded)'
            );
            DB::statement(
                "ALTER TABLE reward_completed_order_grants ADD CONSTRAINT grant_state_valid "
                . "CHECK (state IN ('pending','held','available','expired','reversed'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_completed_order_grants');
    }
};
