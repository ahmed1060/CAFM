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
        Schema::create('ppm_plans', function (Blueprint $table) {
            $table->id();
            $table->string('plan_number')->unique();
            $table->json('name');
            $table->unsignedTinyInteger('frequency'); // FrequencyEnum numeric (1=DAILY, 2=WEEKLY, 3=MONTHLY, 4=QUARTERLY, 5=YEARLY)
            $table->unsignedTinyInteger('status');    // PpmPlanStatusEnum numeric (1=ACTIVE, 2=PAUSED, 3=COMPLETED, 4=DRAFT)
            $table->date('next_due')->nullable();
            $table->date('last_completed')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ppm_plans');
    }
};

