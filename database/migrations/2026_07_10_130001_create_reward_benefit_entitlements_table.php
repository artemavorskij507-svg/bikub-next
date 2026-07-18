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
        Schema::create('reward_benefit_entitlements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referral_id')->nullable()->constrained('reward_referrals')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained('order_price_quotes')->nullOnDelete();
            $table->string('benefit_key');
            $table->string('status')->default('available');
            $table->unsignedInteger('percentage_bps');
            $table->unsignedInteger('cap_ore');
            $table->unsignedBigInteger('eligible_subtotal_ore')->nullable();
            $table->unsignedInteger('discount_ore')->nullable();
            $table->json('policy_snapshot');
            $table->json('calculation_snapshot')->nullable();
            $table->string('issuance_key')->unique();
            $table->timestamp('expires_at');
            $table->timestamp('reserved_at')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->unique('referral_id');
            $table->index(['user_id', 'status', 'expires_at']);
            $table->index(['order_id', 'status']);
        });

        // SQLite cannot add named CHECK constraints after CREATE TABLE. PostgreSQL remains authoritative.
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE reward_benefit_entitlements ADD CONSTRAINT reward_benefit_entitlements_status_check CHECK (status IN ('available','reserved','applied','released','consumed','expired'))");
            DB::statement('ALTER TABLE reward_benefit_entitlements ADD CONSTRAINT reward_benefit_entitlements_percentage_check CHECK (percentage_bps > 0 AND percentage_bps <= 10000)');
            DB::statement('ALTER TABLE reward_benefit_entitlements ADD CONSTRAINT reward_benefit_entitlements_cap_check CHECK (cap_ore > 0)');
            DB::statement('ALTER TABLE reward_benefit_entitlements ADD CONSTRAINT reward_benefit_entitlements_discount_check CHECK (discount_ore IS NULL OR discount_ore <= cap_ore)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_benefit_entitlements');
    }
};
