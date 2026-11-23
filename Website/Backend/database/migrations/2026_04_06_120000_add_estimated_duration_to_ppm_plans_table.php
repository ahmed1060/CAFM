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
            $table->decimal('estimated_duration', 8, 2)->nullable()->after('last_completed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropColumn('estimated_duration');
        });
    }
};
