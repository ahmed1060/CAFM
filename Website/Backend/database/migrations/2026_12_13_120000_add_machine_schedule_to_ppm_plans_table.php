<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, S4 (running-hours PPM, docs/v7/S4-running-hours-ppm.md).
 * A plan with either column set is scheduled per machine (RunningHoursSchedule) and has no next_due;
 * with both empty it is a classic calendar plan, exactly as before.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->unsignedInteger('hours_interval')->nullable()->after('frequency');
            $table->unsignedSmallInteger('calendar_every')->nullable()->after('hours_interval');
        });
    }

    public function down(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropColumn(['hours_interval', 'calendar_every']);
        });
    }
};
