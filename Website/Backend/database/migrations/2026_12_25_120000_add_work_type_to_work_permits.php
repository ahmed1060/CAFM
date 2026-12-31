<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * CLS-07: the permit itself says what kind of work it covers (Hot Work, Confined Space Entry…).
     *
     * A permit already saved stays empty ("Not set") until someone picks its type. Its tasks are not
     * a source: on the live data (30 Nov 2026) their work_type holds the id of an asset category,
     * because the old form offered categories under the label "Work type". Copying it would call
     * a permit Hot Work because its category happens to be number 1.
     */
    public function up(): void
    {
        Schema::table('work_permits', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_type')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('work_permits', function (Blueprint $table) {
            $table->dropColumn('work_type');
        });
    }
};
