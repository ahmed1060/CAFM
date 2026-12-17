<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * P1-29 (D5): work with no department belongs to Maintenance.
 *
 * Finds the Maintenance department (English name "Maintenance", not deleted, active first)
 * and creates it only when it does not exist yet.
 */
final class MaintenanceDepartment
{
    public static function find(): ?int
    {
        $id = DB::table('departments')
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = 'maintenance'")
            ->orderByDesc('active')
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public static function id(): int
    {
        $id = self::find();
        if ($id !== null) {
            return $id;
        }

        $now = Carbon::now();

        return (int) DB::table('departments')->insertGetId([
            'name' => json_encode(['en' => 'Maintenance', 'ar' => 'الصيانة'], JSON_UNESCAPED_UNICODE),
            'description' => null,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
