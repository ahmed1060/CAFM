<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-37 (BE-13): one row per site and period once its daily summary or weekly report went out,
 * so a retried summary job skips the sites it already sent instead of sending them again.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('scheduled_summary_sends', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40);
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->date('period_start');
            $table->timestamp('sent_at');

            $table->unique(['kind', 'site_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_summary_sends');
    }
};
