<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * V7 warehouse, part 1 (step 5.1, docs/v7/WAREHOUSE-DESIGN.md): one row for every change of a
 * part's stock at a site: who, when, how many and why. Rows are never edited or deleted; a mistake
 * is corrected with a new one. A part's stock is the sum of its rows.
 *
 * Every stock already known gets its opening row, so the sum is right from the first day.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('spare_part_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spare_part_id')->constrained('spare_parts')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->unsignedTinyInteger('type');
            $table->decimal('quantity', 12, 2);
            // Empty when the row made the stock unknown again.
            $table->decimal('balance_after', 12, 2)->nullable();
            $table->foreignId('work_order_part_id')->nullable()->constrained('work_order_parts')->nullOnDelete();
            $table->string('reference', 100)->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['spare_part_id', 'site_id', 'id'], 'spare_part_movements_history_idx');
            $table->index(['site_id', 'created_at'], 'spare_part_movements_site_idx');
        });

        DB::statement(<<<'SQL'
            INSERT INTO spare_part_movements (spare_part_id, site_id, type, quantity, balance_after, reason, created_by, created_at)
            SELECT spare_part_id, site_id, 4, quantity_on_hand, quantity_on_hand, 'opening_balance', updated_by, NOW()
            FROM spare_part_stocks WHERE quantity_on_hand IS NOT NULL
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_part_movements');
    }
};
