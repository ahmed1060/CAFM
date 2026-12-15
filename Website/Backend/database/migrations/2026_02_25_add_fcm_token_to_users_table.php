<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('fcm_token')->nullable();
            $table->timestamp('fcm_token_last_used_at')->nullable();
        });

        Schema::dropIfExists('fcm_tokens');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['fcm_token', 'fcm_token_last_used_at']);
        });

        // P1-28 (DB-11): this file runs before 2026_02_25_create_fcm_tokens_table (no time in its
        // name), so its up() finds no fcm_tokens table to drop; that migration's own down() drops it.
    }
};
