<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('api_keys', 'credential_type')) {
            Schema::table('api_keys', function (Blueprint $table) {
                $table->string('credential_type')->default('secret')->after('provider');
                $table->string('public_id')->nullable()->after('encrypted_secret');
                $table->string('purpose')->nullable()->after('public_id');
                $table->json('metadata')->nullable()->after('purpose');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('api_keys', 'credential_type')) {
            Schema::table('api_keys', function (Blueprint $table) {
                $table->dropColumn(['credential_type', 'public_id', 'purpose', 'metadata']);
            });
        }
    }
};
