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
        Schema::create('site_service_slas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->unsignedTinyInteger('service_type'); // ServiceTypeEnum numeric (1=MAINTENANCE, 2=CLEANING, etc.)
            $table->unsignedTinyInteger('priority')->nullable(); // Priority level (custom, not enum - can be nullable)

            // Times in minutes
            $table->unsignedInteger('response_time_during_minutes')->default(0);
            $table->unsignedInteger('resolution_time_during_minutes')->default(0);
            $table->unsignedInteger('response_time_after_minutes')->default(0);
            $table->unsignedInteger('resolution_time_after_minutes')->default(0);

            $table->timestamps();

            $table->unique(['site_id', 'service_type', 'priority'], 'site_service_slas_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_service_slas');
    }
};
