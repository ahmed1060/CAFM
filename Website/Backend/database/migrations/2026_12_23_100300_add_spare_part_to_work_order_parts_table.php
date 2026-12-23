<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial: a part on an Industrial work order comes from the machine's parts list and
 * links to its catalog part. The part number and description stay copied on the row, so the order
 * still reads the same if the catalog changes. Facility rows keep spare_part_id empty.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_order_parts', function (Blueprint $table) {
            $table->foreignId('spare_part_id')->nullable()->after('asset_id')
                ->constrained('spare_parts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('work_order_parts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('spare_part_id');
        });
    }
};
