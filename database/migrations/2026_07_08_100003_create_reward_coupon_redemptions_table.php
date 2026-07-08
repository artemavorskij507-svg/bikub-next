<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('reward_coupons')->cascadeOnDelete();
            $table->foreignId('store_partner_id')->nullable()->constrained('reward_store_partners')->nullOnDelete();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('accepted'); // accepted|rejected
            $table->text('reason')->nullable();
            $table->string('request_fingerprint')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('coupon_id');
            $table->index('status');
            $table->index('store_partner_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_coupon_redemptions');
    }
};
