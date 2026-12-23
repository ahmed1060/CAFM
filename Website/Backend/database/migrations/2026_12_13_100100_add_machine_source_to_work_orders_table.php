<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, S2 part 3 (decision M2): how the machine got onto a request
 * (1 scanned, 2 picked from the list) and the staff note when it was picked on a
 * scan-only site (damaged or missing sticker).
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('machine_source')->nullable()->after('asset_id');
            $table->string('machine_note', 255)->nullable()->after('machine_source');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['machine_source', 'machine_note']);
        });
    }
};
