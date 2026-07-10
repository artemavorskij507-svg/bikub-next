<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reward_coupon_redemptions', function (Blueprint $table) {
            $table->foreignId('customer_user_id')
                ->nullable()
                ->after('redeemed_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->string('attribution_source')
                ->nullable()
                ->after('customer_user_id');

            $table->index('customer_user_id');
            $table->index('attribution_source');
            $table->index(['coupon_id', 'customer_user_id'], 'rcr_coupon_customer_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reward_coupon_redemptions', function (Blueprint $table) {
            $table->dropIndex('rcr_coupon_customer_idx');
            $table->dropIndex(['attribution_source']);
            $table->dropIndex(['customer_user_id']);
            $table->dropConstrainedForeignId('customer_user_id');
            $table->dropColumn('attribution_source');
        });
    }
};
