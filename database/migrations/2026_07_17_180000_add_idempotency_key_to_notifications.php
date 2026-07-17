<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // Idempotency key lets us guarantee "one notification per support
            // reply message" at the database level and prevents duplicate
            // in-app/toast/Web-Push notifications on reconnect or refetch.
            $table->string('idempotency_key')->nullable()->after('data')->index();
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
