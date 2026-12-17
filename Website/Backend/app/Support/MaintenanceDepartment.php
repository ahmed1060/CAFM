<?php

namespace App\Support;

use App\Enums\ServiceTypeEnum;
use App\Models\Department;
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

        // P1-31: created through the model, so every site of the company offers it, with the
        // Maintenance code, class and categories.
        $type = LegacyServiceTypes::TYPES[ServiceTypeEnum::MAINTENANCE];
        $department = Department::query()->create([
            'company_id' => $companyId,
            'code' => Department::query()->where('company_id', $companyId)->where('code', $type['code'])->exists() ? null : $type['code'],
            'service_class' => $type['class'],
            'name' => ['en' => $type['en'], 'ar' => $type['ar']],
            'active' => true,
        ]);

        $sort = 0;
        foreach (LegacyServiceTypes::MAINTENANCE_CATEGORIES as $name) {
            $department->categories()->create(['name' => $name, 'active' => true, 'sort_order' => ++$sort]);
        }

        return (int) $department->id;
    }
}
