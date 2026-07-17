<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * secret_masked stores a display-only mask of provider secrets. Some
     * provider keys produce masks longer than varchar(32) (e.g. 36-char Kassal
     * keys). Extend to varchar(255) so masked values always fit. Additive only.
     */
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->string('secret_masked', 255)->change();
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->string('secret_masked', 32)->change();
        });
    }
};
