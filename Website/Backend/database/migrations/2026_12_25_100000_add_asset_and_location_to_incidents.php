<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CLS-05 (IC-12): an incident may point at the Industrial machine, the building and the floor it
 * happened at. All three are optional, and old incidents keep them empty.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->foreignId('asset_id')->nullable()->after('site_id')->constrained('assets')->nullOnDelete();
            $table->foreignId('building_id')->nullable()->after('asset_id')->constrained('buildings')->nullOnDelete();
            $table->foreignId('floor_id')->nullable()->after('building_id')->constrained('floors')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('floor_id');
            $table->dropConstrainedForeignId('building_id');
            $table->dropConstrainedForeignId('asset_id');
        });
    }
};
