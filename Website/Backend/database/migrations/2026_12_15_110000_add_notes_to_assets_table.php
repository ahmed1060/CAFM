<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FRM-08: the web asset form has always sent "Notes", but there was no column, so
 * the text was dropped.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('assets', 'notes')) {
            return;
        }

        Schema::table('assets', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('specifications');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('assets', 'notes')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->dropColumn('notes');
            });
        }
    }
};
