<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->string('queue_batch_id')->nullable()->after('status');
            $table->unsignedInteger('total_chunks')->nullable()->after('queue_batch_id');
            $table->unsignedInteger('processed_chunks')->default(0)->after('total_chunks');
        });
    }

    public function down(): void
    {
        Schema::table('import_batches', function (Blueprint $table) {
            $table->dropColumn(['queue_batch_id', 'total_chunks', 'processed_chunks']);
        });
    }
};
