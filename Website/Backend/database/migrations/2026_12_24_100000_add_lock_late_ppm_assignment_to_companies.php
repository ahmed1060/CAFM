<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a late PPM can still be given to a technician (docs/CONCEPT-CHANGES.md, CC-1).
 * Off: it can. Before this column every company worked as if it were on.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('lock_late_ppm_assignment')->default(false)->after('two_factor_required');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('lock_late_ppm_assignment');
        });
    }
};
