<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('system_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->nullableMorphs('subject');
            $table->nullableMorphs('actor');
            $table->string('action', 64);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id', 'created_at'], 'system_logs_subject_created_idx');
            $table->index(['actor_type', 'actor_id', 'created_at'], 'system_logs_actor_created_idx');
            $table->index(['site_id', 'created_at'], 'system_logs_site_created_idx');
            $table->index('action', 'system_logs_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_logs');
    }
};
