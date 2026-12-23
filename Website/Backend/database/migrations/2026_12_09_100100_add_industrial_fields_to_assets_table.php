<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * V7 / CAFM Industrial, S1: asset domain (facility / industrial) and the industrial fields.
 * Every existing asset becomes facility through the column default, so nothing changes for it.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->unsignedTinyInteger('asset_domain')->default(1)->after('service_class')->index();
            $table->foreignId('parent_id')->nullable()->after('asset_domain')
                ->constrained('assets')->restrictOnDelete();
            $table->unsignedTinyInteger('industrial_level')->nullable()->after('parent_id');
            $table->foreignId('production_line_id')->nullable()->after('industrial_level')
                ->constrained('production_lines')->nullOnDelete();
            $table->string('line_area', 100)->nullable()->after('production_line_id');
            $table->unsignedSmallInteger('line_position')->nullable()->after('line_area');
            $table->char('criticality', 1)->nullable()->after('line_position');
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropForeign(['production_line_id']);
            $table->dropIndex(['asset_domain']);
            $table->dropColumn([
                'asset_domain', 'parent_id', 'industrial_level', 'production_line_id',
                'line_area', 'line_position', 'criticality',
            ]);
        });
    }
};
