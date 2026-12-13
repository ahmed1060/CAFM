<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 S4: readings of a machine's running-hours counter. Units and components use their machine's.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('asset_meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->decimal('reading', 12, 1);
            $table->dateTime('read_at');
            $table->unsignedTinyInteger('source');
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_meter_readings');
    }
};
