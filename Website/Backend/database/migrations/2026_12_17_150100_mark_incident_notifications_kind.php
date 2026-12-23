<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * P1-35 (FRM-22): incident notifications were saved with the kind "other"; give the old ones
 * the new "incident" kind so the apps can open the incident from them.
 */
return new class () extends Migration {
    public function up(): void
    {
        DB::table('notifications')
            ->where('reference_type', 'App\\Models\\Incident')
            ->update(['reference_kind' => 'incident']);
    }

    public function down(): void
    {
        DB::table('notifications')
            ->where('reference_kind', 'incident')
            ->update(['reference_kind' => 'other']);
    }
};
