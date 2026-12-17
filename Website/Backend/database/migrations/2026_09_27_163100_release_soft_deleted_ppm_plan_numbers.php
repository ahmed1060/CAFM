<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Soft-deleted PPM plans still occupied unique plan_number values.
     * Release them so delete → re-import with empty plan numbers works.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ppm_plans')) {
            return;
        }

        DB::table('ppm_plans')
            ->whereNotNull('deleted_at')
            ->whereNotNull('plan_number')
            ->where('plan_number', '!=', '')
            ->where('plan_number', 'not like', '%__del__%')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('ppm_plans')
                        ->where('id', $row->id)
                        ->update([
                            'plan_number' => $row->plan_number . '__del__' . $row->id,
                        ]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ppm_plans')) {
            return;
        }

        DB::table('ppm_plans')
            ->whereNotNull('deleted_at')
            ->where('plan_number', 'like', '%__del__%')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $restored = preg_replace('/__del__' . preg_quote((string) $row->id, '/') . '$/', '', (string) $row->plan_number);
                    if ($restored === null || $restored === '' || $restored === $row->plan_number) {
                        continue;
                    }

                    $taken = DB::table('ppm_plans')
                        ->where('plan_number', $restored)
                        ->where('id', '!=', $row->id)
                        ->exists();

                    if ($taken) {
                        continue;
                    }

                    DB::table('ppm_plans')
                        ->where('id', $row->id)
                        ->update(['plan_number' => $restored]);
                }
            });
    }
};
