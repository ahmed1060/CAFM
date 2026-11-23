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
        Schema::create('checklist_task_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checklist_id')->nullable()->constrained('ppm_checklists')->nullOnDelete();
            $table->json('name');
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['checklist_id', 'order']);
            $table->index('order');
        });

        Schema::table('maintenance_tasks', function (Blueprint $table) {
            $table->foreignId('task_group_id')
                ->nullable()
                ->after('checklist_id')
                ->constrained('checklist_task_groups')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_group_id');
        });

        Schema::dropIfExists('checklist_task_groups');
    }
};
