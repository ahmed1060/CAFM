<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-29 (WO-05, INT-10, owner decision 15 Dec): a company-wide default SLA per priority.
 * Used when a site has no SLA row for the request's service type and priority.
 * No soft deletes, so a removed default can always be set again.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('company_default_slas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->unsignedTinyInteger('priority');
            $table->unsignedInteger('response_time_during_minutes');
            $table->unsignedInteger('resolution_time_during_minutes');
            $table->unsignedInteger('response_time_after_minutes');
            $table->unsignedInteger('resolution_time_after_minutes');
            $table->timestamps();

            $table->unique(['company_id', 'priority'], 'company_default_slas_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_default_slas');
    }
};
