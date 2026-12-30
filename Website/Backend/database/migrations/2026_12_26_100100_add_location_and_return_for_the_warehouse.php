<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 warehouse, part 1 (step 5.1): the shelf a part is kept on at a site, and what came back of a
 * part issued to a work order and not all used. `quantity_returned` empty = nobody confirmed yet;
 * 0 = confirmed that nothing came back.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('spare_part_stocks', function (Blueprint $table) {
            $table->string('location', 100)->nullable()->after('min_stock');
        });
        Schema::table('work_order_parts', function (Blueprint $table) {
            $table->decimal('quantity_returned', 10, 2)->nullable()->after('quantity_used');
            $table->foreignId('returned_by')->nullable()->after('used_at')->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable()->after('returned_by');
        });
    }

    public function down(): void
    {
        Schema::table('work_order_parts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returned_by');
            $table->dropColumn(['quantity_returned', 'returned_at']);
        });
        Schema::table('spare_part_stocks', function (Blueprint $table) {
            $table->dropColumn('location');
        });
    }
};
