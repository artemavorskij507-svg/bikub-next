<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * R3B — Loyalty bonus campaigns.
     *
     * No-fake: pilot loyalty BENEFITS only. There is no monetary value,
     * no monetary columns here.
     * Reward is expressed as `points_value` (benefit units), never money.
     */
    public function up(): void
    {
        Schema::create('reward_bonus_campaigns', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique()->nullable();

            $table->string('type')->default('manual'); // first_order|referral_qualified|coupon_redeemed|manual|seasonal
            $table->string('target')->default('customer'); // customer|worker|partner
            $table->string('reward_type')->default('points'); // points only for now

            $table->unsignedInteger('points_value')->nullable(); // benefit units, NOT money

            $table->string('status')->default('draft'); // draft|active|paused|expired|archived

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('uses_count')->default(0);

            $table->json('terms')->nullable();
            $table->json('metadata')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index('type');
            $table->index('target');
            $table->index('status');
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_bonus_campaigns');
    }
};
