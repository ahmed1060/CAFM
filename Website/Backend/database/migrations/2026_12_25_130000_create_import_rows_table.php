<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BE-14: which spreadsheet row made which record, so a chunk that runs again, or a file that is
 * uploaded again, doesn't make its records twice.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row');
            // sha256 of the import type, its site or company, and the row's cells
            $table->char('fingerprint', 64)->unique();
            $table->unsignedBigInteger('record_id')->nullable();
            $table->json('created')->nullable();
            $table->timestamps();

            $table->index(['import_batch_id', 'row']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
    }
};
