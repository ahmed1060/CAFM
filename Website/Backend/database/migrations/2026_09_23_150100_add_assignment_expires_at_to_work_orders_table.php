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
        Schema::table('work_orders', function (Blueprint $table) {
            // Snapshot of assign window end for Open PPM (from plan.assign_due_days at generation).
            // Null = no assignment expiry.
            $table->timestamp('assignment_expires_at')->nullable()->after('ppm_due_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn('assignment_expires_at');
        });
    }
};
