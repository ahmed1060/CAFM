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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('content')->nullable();
            $table->nullableMorphs('reference'); // reference_id, reference_type
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamp('read_at')->nullable();
            $table->string('notification_channels')->nullable(); // e.g. '1,5' for DATABASE,APP
            $table->json('delivery_statuses')->nullable(); // {\"1\": true, \"5\": false}
            $table->boolean('is_global')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
