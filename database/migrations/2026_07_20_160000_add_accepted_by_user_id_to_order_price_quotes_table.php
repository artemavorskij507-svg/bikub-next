<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_price_quotes', function (Blueprint $table): void {
            $table->foreignId('accepted_by_user_id')
                ->nullable()
                ->after('accepted_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_price_quotes', function (Blueprint $table): void {
            $table->dropForeign(['accepted_by_user_id']);
            $table->dropColumn('accepted_by_user_id');
        });
    }
};
