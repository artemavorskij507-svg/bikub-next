<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('referral_code_id')->nullable()->constrained('reward_referral_codes')->nullOnDelete();
            $table->string('status')->default('pending'); // pending|registered|qualified|rejected|cancelled
            $table->foreignId('qualifying_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamp('qualified_at')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->json('fraud_flags')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['referrer_user_id']);
            $table->index(['referred_user_id']);
            $table->index(['referral_code_id']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_referrals');
    }
};
