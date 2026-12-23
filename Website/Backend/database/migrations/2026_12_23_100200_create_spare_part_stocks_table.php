<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, stock of a catalog part (owner, Dec 23: "the structure ready for the data
 * when it comes"): how many are on hand and the minimum to keep, per part per site. Empty means
 * unknown and is never shown as zero. Nothing deducts stock yet: using a part on a work order
 * leaves these numbers alone until the warehouse module. is_test_data marks rows made by
 * `spare-parts:fill-test-data`, so `spare-parts:clear-test-data` removes those and nothing else.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('spare_part_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spare_part_id')->constrained('spare_parts')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->decimal('quantity_on_hand', 12, 2)->nullable();
            $table->decimal('min_stock', 12, 2)->nullable();
            $table->boolean('is_test_data')->default(false)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['spare_part_id', 'site_id']);
            $table->index('site_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_part_stocks');
    }
};
