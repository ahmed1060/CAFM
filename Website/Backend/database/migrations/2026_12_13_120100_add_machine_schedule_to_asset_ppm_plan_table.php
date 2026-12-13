<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 S4: where each machine on a machine-schedule plan stands: when the PPM was last done on it,
 * the counter then, and the hours and date at which it falls due next.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('asset_ppm_plan', function (Blueprint $table) {
            $table->date('last_done_at')->nullable()->after('ppm_plan_id');
            $table->decimal('last_done_hours', 12, 1)->nullable()->after('last_done_at');
            $table->decimal('due_hours', 12, 1)->nullable()->after('last_done_hours');
            $table->date('due_date')->nullable()->after('due_hours');
        });
    }

    public function down(): void
    {
        Schema::table('asset_ppm_plan', function (Blueprint $table) {
            $table->dropColumn(['last_done_at', 'last_done_hours', 'due_hours', 'due_date']);
        });
    }
};
