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
            // Days after ppm cycle open (ppm_due_date) during which technician assign is allowed.
            // Null = no assignment window (legacy: assign anytime until completed).
            $table->unsignedInteger('assign_due_days')->nullable()->after('estimated_duration');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropColumn('assign_due_days');
        });
    }
};
