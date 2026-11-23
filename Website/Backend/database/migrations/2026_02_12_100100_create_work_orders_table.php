<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnDelete();
            $table->foreignId('floor_id')->constrained('floors')->cascadeOnDelete();
            $table->string('sub_location')->nullable();
            $table->unsignedTinyInteger('service_type'); // ServiceTypeEnum
            $table->unsignedTinyInteger('maintenance_category')->nullable(); // MaintenanceCategoryEnum, when service_type = MAINTENANCE
            $table->unsignedTinyInteger('priority'); // WorkOrderPriorityEnum 1-4
            $table->text('description');
            $table->unsignedTinyInteger('status'); // WorkOrderStatusEnum
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->text('external_request_id')->nullable();
            $table->text('external_source')->nullable();
            $table->string('wo_number')->unique();
            $table->timestamp('target_response_at')->nullable();
            $table->timestamp('target_resolution_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('on_hold_reason')->nullable();
            $table->text('location')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
