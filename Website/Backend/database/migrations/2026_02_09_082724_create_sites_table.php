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
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            // Basic Information
            $table->json('name');
            $table->json('client_name')->nullable();
            $table->unsignedTinyInteger('site_type')->nullable(); // SiteTypeEnum numeric (1=MALL, 2=HOSPITAL, etc.)
            $table->unsignedTinyInteger('status')->default(1); // SiteStatusEnum numeric (1=ACTIVE)

            // Location
            $table->json('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Site Manager (Relation to User)
            $table->foreignId('site_manager_id')->nullable()->constrained('users')->nullOnDelete();

            // SLA Configuration
            $table->unsignedTinyInteger('contract_type')->nullable(); // ContractTypeEnum numeric (1=STANDARD_SUPPORT, 2=PREMIUM_SUPPORT, etc.)
            $table->unsignedTinyInteger('working_hours_type')->nullable(); // WorkingHoursTypeEnum numeric (1=HOURS_24, 2=SHIFT_BASED)
            $table->time('working_hours_start')->nullable(); // e.g., 08:00:00
            $table->time('working_hours_end')->nullable(); // e.g., 17:00:00

            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
