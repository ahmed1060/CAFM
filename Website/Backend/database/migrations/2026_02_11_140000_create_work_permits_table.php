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
        Schema::create('work_permits', function (Blueprint $table) {
            $table->id();
            $table->string('checklist_number')->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('category'); // SafetyCategoryEnum numeric (1=PRE_WORK, 2=ACTIVE_WORK, etc.)
            $table->boolean('mandatory')->default(false);
            $table->timestamp('last_updated')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_permits');
    }
};
