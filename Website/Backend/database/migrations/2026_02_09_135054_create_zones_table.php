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
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            // Each zone belongs to a building (building -> zone)
            // Note: building table is created in a later migration, so we avoid adding
            // a foreign key constraint here to keep migration order valid.
            $table->unsignedBigInteger('building_id');
            $table->json('name');
            $table->json('zone_type')->nullable(); // e.g. area, block, sector
            $table->json('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
