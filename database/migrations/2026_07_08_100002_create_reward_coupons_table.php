<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_coupons', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type')->default('pilot'); // percent|fixed|service|pilot
            $table->decimal('value', 10, 2)->nullable(); // benefit amount, NOT a cash balance
            $table->string('currency')->nullable()->default(null); // null = BiKuBe benefit unit, not NOK
            $table->string('status')->default('draft'); // draft|active|redeemed|revoked|expired

            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('store_partner_id')->nullable()->constrained('reward_store_partners')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('redeemed_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->unsignedInteger('max_uses')->default(1);
            $table->unsignedInteger('uses_count')->default(0);

            $table->json('qr_payload')->nullable(); // generated QR payload snapshot
            $table->json('terms')->nullable();
            $table->json('fraud_flags')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('type');
            $table->index('user_id');
            $table->index('store_partner_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_coupons');
    }
};
