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
        Schema::create('reward_point_redemptions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained('order_price_quotes')->nullOnDelete();
            $table->string('benefit_key');
            $table->string('status')->default('reserved');
            $table->unsignedInteger('points_cost');
            $table->unsignedBigInteger('eligible_subtotal_ore')->nullable();
            $table->unsignedInteger('benefit_ore')->nullable();
            $table->json('policy_snapshot');
            $table->json('calculation_snapshot')->nullable();
            $table->string('reservation_key')->unique();
            $table->string('spend_key')->nullable()->unique();
            $table->string('reversal_key')->nullable()->unique();
            $table->foreignId('spend_ledger_id')->nullable()->constrained('reward_point_ledger')->nullOnDelete();
            $table->foreignId('reversal_ledger_id')->nullable()->constrained('reward_point_ledger')->nullOnDelete();
            $table->timestamp('reserved_at');
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('spent_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->unique('order_id');
            $table->index(['user_id', 'status']);
        });

        // SQLite cannot add named CHECK constraints after CREATE TABLE. PostgreSQL remains authoritative.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE reward_point_redemptions ADD CONSTRAINT reward_point_redemptions_status_check CHECK (status IN ('reserved','applied','spent','released','reversed'))");
            DB::statement('ALTER TABLE reward_point_redemptions ADD CONSTRAINT reward_point_redemptions_points_check CHECK (points_cost > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_point_redemptions');
    }
};
