<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, S2 part 3 (decision M2): per-site "Require machine scan", off by default.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->boolean('require_machine_scan')->default(false)->after('qr_scan_radius_meters');
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn('require_machine_scan');
        });
    }
};
