<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * P1-29 (D5): work with no department belongs to Maintenance.
 * P1-30 (D2): each company has its own Maintenance department.
 *
 * Finds the company's Maintenance department (English name "Maintenance", not deleted, active
 * first) and creates it only when it does not exist yet.
 */
final class MaintenanceDepartment
{
    public static function find(int $companyId): ?int
    {
        $id = DB::table('departments')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = 'maintenance'")
            ->orderByDesc('active')
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public static function id(int $companyId): int
    {
        $id = self::find($companyId);
        if ($id !== null) {
            return $id;
        }

        $now = Carbon::now();

        return (int) DB::table('departments')->insertGetId([
            'company_id' => $companyId,
            'name' => json_encode(['en' => 'Maintenance', 'ar' => 'الصيانة'], JSON_UNESCAPED_UNICODE),
            'description' => null,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
