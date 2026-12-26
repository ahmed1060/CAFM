<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 warehouse, part 3 (step 5.1, decision Q5): when the site was told that this part must be
 * reordered. Empty = not told, or filled up since.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('spare_part_stocks', function (Blueprint $table) {
            $table->timestamp('reorder_notified_at')->nullable()->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('spare_part_stocks', function (Blueprint $table) {
            $table->dropColumn('reorder_notified_at');
        });
    }
};
