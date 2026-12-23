<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, parts catalog (owner decisions Dec 23): one row per part a company uses on
 * its machines, Industrial only. A part is one maker's part number: the same number from two makers
 * is two parts. maker_key and part_number_key hold the cleaned values the unique key compares, so a
 * second import finds the part again however the cells were spaced or cased. The part number is
 * text, so leading zeros stay.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('maker', 150)->nullable();
            $table->string('maker_key', 150)->default('');
            $table->string('part_number', 100);
            $table->string('part_number_key', 100);
            $table->string('description');
            $table->string('description_original')->nullable();
            $table->string('category', 100)->nullable();
            $table->string('spare_class', 50)->nullable();
            $table->string('failure_characteristic', 100)->nullable();
            $table->string('rated_life', 100)->nullable();
            $table->string('unit', 20)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'maker_key', 'part_number_key'], 'spare_parts_company_maker_number_unique');
            $table->index(['company_id', 'part_number_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_parts');
    }
};
