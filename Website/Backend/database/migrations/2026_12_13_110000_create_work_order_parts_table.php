<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, S3 (fix plan 2.D, CLS-10): one record per spare part on a work order,
 * corrective or PPM, from the request to the fitting: requested -> approved -> issued -> used
 * (or rejected / cancelled). Replaces work_order_spare_parts_requests and work_order_spare_parts,
 * which stay in place until the V2 release. Design: docs/v7/S3-spare-parts.md.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('work_order_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained('work_orders')->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('part_number', 100)->nullable();
            $table->string('description');
            $table->decimal('quantity', 10, 2);
            $table->string('unit', 20)->default('pcs');
            $table->decimal('quantity_used', 10, 2)->nullable();
            $table->unsignedTinyInteger('status')->index();
            $table->text('reason')->nullable();
            $table->string('po_number')->nullable();
            $table->string('estimated_delivery')->nullable();
            $table->string('decision_note')->nullable();
            foreach (['requested', 'approved', 'issued', 'used'] as $step) {
                $table->foreignId($step.'_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp($step.'_at')->nullable();
            }
            $table->string('legacy_source', 40)->nullable();
            $table->unsignedBigInteger('legacy_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['work_order_id', 'status']);
            $table->unique(['legacy_source', 'legacy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_parts');
    }
};
