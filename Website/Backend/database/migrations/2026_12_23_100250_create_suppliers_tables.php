<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, suppliers of catalog parts (owner, Dec 23: "prepare the suppliers too").
 * The repository had no suppliers or vendors record, so this is the first: one list per company,
 * found again by its cleaned name (name_key). A part can have several suppliers, each with its own
 * part number and lead time. Empty until the client's data comes; is_test_data marks rows made by
 * `spare-parts:fill-test-data`, so `spare-parts:clear-test-data` removes those and nothing else.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('name_key', 150);
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_test_data')->default(false)->index();
            $table->timestamps();

            $table->unique(['company_id', 'name_key']);
        });

        Schema::create('spare_part_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spare_part_id')->constrained('spare_parts')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('supplier_part_number', 100)->nullable();
            $table->string('lead_time', 50)->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->boolean('is_test_data')->default(false)->index();
            $table->timestamps();

            $table->unique(['spare_part_id', 'supplier_id']);
            $table->index('supplier_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_part_suppliers');
        Schema::dropIfExists('suppliers');
    }
};
