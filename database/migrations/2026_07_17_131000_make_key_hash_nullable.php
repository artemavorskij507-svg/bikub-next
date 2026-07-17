<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Provider-managed credentials (encrypted secrets) stored in the api_keys
     * table do not have a key_hash — that column only applies to generated
     * API keys. Make it nullable so provider records can be inserted.
     * No data is deleted or modified.
     */
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->string('key_hash')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Restoring NOT NULL is unsafe without backfilling; left as nullable.
    }
};
