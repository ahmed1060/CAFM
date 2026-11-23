<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('incident_media', function (Blueprint $table) {
            $table->dropColumn(['media_type', 'file_name', 'file_size']);
        });
    }

    public function down(): void
    {
        Schema::table('incident_media', function (Blueprint $table) {
            $table->unsignedTinyInteger('media_type')->default(1)->after('incident_id');
            $table->string('file_name', 500)->nullable()->after('file_url');
            $table->unsignedBigInteger('file_size')->nullable()->after('file_name');
        });
    }
};
