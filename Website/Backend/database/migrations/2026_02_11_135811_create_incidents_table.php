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
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('incident_number')->unique();
            $table->string('title', 255);
            $table->string('type', 100); // Free-text incident type
            $table->unsignedTinyInteger('classification'); // IncidentClassificationEnum numeric (1=PERSONNEL, 2=EQUIPMENT_ASSET, etc.)
            $table->unsignedTinyInteger('severity'); // IncidentSeverityEnum numeric (1=MINOR, 2=MODERATE, 3=SERIOUS, 4=CRITICAL)
            $table->unsignedTinyInteger('status'); // IncidentStatusEnum numeric (1=REPORTED, 2=INVESTIGATING, 3=RESOLVED, 4=CLOSED)
            $table->foreignId('reported_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->dateTime('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
