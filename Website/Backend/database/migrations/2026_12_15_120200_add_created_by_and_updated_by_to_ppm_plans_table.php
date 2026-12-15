<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1-26: a PPM plan records who created it and who last edited it. Plans made before this
 * change keep both empty, because nothing recorded it then.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('service_class')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
