<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 32)->nullable()->unique();
            $table->timestampTz('phone_verified_at')->nullable();
            $table->jsonb('communication_preferences')->default(json_encode(['email' => true, 'sms' => false, 'push' => false, 'marketing' => false]));
        });
    }
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['phone', 'phone_verified_at', 'communication_preferences']));
    }
};
