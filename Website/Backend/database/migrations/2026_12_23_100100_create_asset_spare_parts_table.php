<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, the machine's parts list (BOM, owner decisions Dec 23): one row per place a
 * catalog part is fitted on a machine, unit or component: its assembly, its position on the maker's
 * drawing and how many are fitted there. place_key is a hash of the cleaned assembly, group and
 * position, so the same place is found again on a second import. An empty quantity stays empty: it
 * means "not given", not 1. Critical spares are a flag on the row.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('asset_spare_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('spare_part_id')->constrained('spare_parts')->restrictOnDelete();
            $table->string('assembly_no', 100)->nullable();
            $table->string('assembly_group', 150)->nullable();
            $table->string('position', 50)->nullable();
            $table->char('place_key', 40);
            $table->decimal('quantity', 10, 2)->nullable();
            $table->string('unit', 20)->nullable();
            $table->boolean('is_critical')->default(false);
            $table->string('electrical_tag', 150)->nullable();
            $table->string('process_unit', 150)->nullable();
            $table->string('source_document')->nullable();
            $table->string('source_page', 50)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['asset_id', 'spare_part_id', 'place_key'], 'asset_spare_parts_place_unique');
            $table->index('spare_part_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_spare_parts');
    }
};
