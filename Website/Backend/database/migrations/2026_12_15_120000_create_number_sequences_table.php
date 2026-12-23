<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-26 (PERF-04): one counter row per numbered series (for example work_orders:2026).
 * Numbers are taken from the row under a lock, so two people creating at the same
 * moment no longer get the same number. A new row starts from the highest number
 * already in use, so existing numbers carry on without a gap.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
