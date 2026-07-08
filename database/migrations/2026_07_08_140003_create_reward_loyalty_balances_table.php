<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R3B — Loyalty points balance (per user).
     *
     * No-fake: this is a PILOT LOYALTY POINTS balance, NOT a wallet, NOT a
     * monetary balance. All columns are
     * unsigned point counters. No monetary fields exist.
     * The route is /account/rewards/loyalty — never /wallet (that is the
     * worker earnings module).
     */
    public function up(): void
    {
        Schema::create('reward_loyalty_balances', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();

            $table->unsignedInteger('points_balance')->default(0);
            $table->unsignedInteger('points_pending')->default(0);
            $table->unsignedInteger('points_lifetime_earned')->default(0);
            $table->unsignedInteger('points_lifetime_spent')->default(0);
            $table->unsignedInteger('points_expired')->default(0);

            $table->string('status')->default('active'); // active|paused|revoked

            $table->timestamp('disclaimer_accepted_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_loyalty_balances');
    }
};
