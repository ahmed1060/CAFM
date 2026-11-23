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
        Schema::create('ppm_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ppm_plan_id')->constrained('ppm_plans')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('asset_categories')->nullOnDelete();
            $table->json('name');
            $table->unsignedTinyInteger('frequency'); // FrequencyEnum numeric (1=DAILY, 2=WEEKLY, 3=MONTHLY, 4=QUARTERLY, 5=YEARLY)
            $table->string('duration')->nullable(); // e.g., "45 minutes", "1 hour"
            $table->text('safety_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ppm_checklists');
    }
};
