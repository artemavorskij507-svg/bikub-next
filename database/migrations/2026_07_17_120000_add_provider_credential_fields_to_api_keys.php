<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Narrow migration: extend the existing api_keys table so it can safely
     * represent a managed provider credential (e.g. Kassal) without touching
     * the existing API-key hash model used by the API auth flow.
     *
     * Additive only — no columns dropped, no data deleted.
     */
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->string('provider')->nullable()->after('name');
            $table->string('environment', 16)->nullable()->after('provider');
            $table->text('encrypted_secret')->nullable()->after('environment');
            $table->string('secret_masked', 32)->nullable()->after('encrypted_secret');
            $table->text('base_url')->nullable()->after('secret_masked');
            $table->integer('cache_ttl')->nullable()->after('base_url');
            $table->timestamp('rotated_at')->nullable()->after('cache_ttl');
            $table->string('last_health_status', 32)->nullable()->after('rotated_at');
            $table->timestamp('last_health_at')->nullable()->after('last_health_status');
            $table->text('last_health_error')->nullable()->after('last_health_at');

            $table->index(['provider', 'environment'], 'api_keys_provider_env_index');
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropIndex('api_keys_provider_env_index');
            $table->dropColumn([
                'provider',
                'environment',
                'encrypted_secret',
                'secret_masked',
                'base_url',
                'cache_ttl',
                'rotated_at',
                'last_health_status',
                'last_health_at',
                'last_health_error',
            ]);
        });
    }
};
