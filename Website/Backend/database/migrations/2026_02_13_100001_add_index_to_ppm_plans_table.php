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
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->index(['status', 'next_due'], 'idx_ppm_plans_status_next_due');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropIndex('idx_ppm_plans_status_next_due');
        });
    }
};
