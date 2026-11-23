<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('work_permit_tasks', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_type')->nullable()->after('work_permit_id');
        });
    }

    public function down(): void
    {
        Schema::table('work_permit_tasks', function (Blueprint $table) {
            $table->dropColumn('work_type');
        });
    }
};
