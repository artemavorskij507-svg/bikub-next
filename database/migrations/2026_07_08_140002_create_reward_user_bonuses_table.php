<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R3B — User bonuses (manual grant / campaign assignment).
     *
     * No-fake: this is a loyalty benefit record, NOT money. No monetary value, no
     * monetary columns. `points_value` is benefit units only.
     * A bonus is only turned into loyalty points via RewardLoyaltyService
     * (approved + applied), never directly mutating any balance.
     */
    public function up(): void
    {
        Schema::create('reward_user_bonuses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->foreignId('reward_bonus_campaign_id')
                ->nullable()
                ->constrained('reward_bonus_campaigns')
                ->nullOnDelete();

            $table->string('status')->default('pending'); // pending|approved|applied|expired|revoked

            $table->unsignedInteger('points_value')->default(0); // benefit units, NOT money

            $table->string('reason')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('reward_bonus_campaign_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_user_bonuses');
    }
};
