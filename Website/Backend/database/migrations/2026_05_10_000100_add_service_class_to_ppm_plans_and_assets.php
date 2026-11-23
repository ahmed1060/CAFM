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
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('service_class')
                ->nullable()
                ->after('site_id');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedTinyInteger('service_class')
                ->nullable()
                ->after('category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('service_class');
        });

        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropColumn('service_class');
        });
    }
};
