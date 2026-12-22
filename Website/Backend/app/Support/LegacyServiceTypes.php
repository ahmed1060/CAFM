<?php

namespace App\Support;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\ServiceTypeEnum;
use Illuminate\Support\Facades\DB;

/**
 * P1-31 (D1): the fixed service types and Maintenance categories are now each company's
 * departments and categories. This maps the old values to the new records, for app versions
 * already installed that still send `service_type` and `maintenance_category`, and for PPM work
 * orders until P1-32 gives them a department.
 */
final class LegacyServiceTypes
{
    /**
     * `match` lists the English department names that count as the service type, in order of
     * preference (owner, 20 Dec 2026: Cleaning is House Keeping, Landscape is Agriculture).
     * Without it the type's own `en` name is used.
     *
     * @var array<int, array{en: string, ar: string, code: string, class: int, match?: list<string>}>
     */
    public const TYPES = [
        ServiceTypeEnum::MAINTENANCE => ['en' => 'Maintenance', 'ar' => 'الصيانة', 'code' => 'MNT', 'class' => ServiceClassEnum::HARD],
        ServiceTypeEnum::CLEANING => ['en' => 'Cleaning', 'ar' => 'تنظيف', 'code' => 'HK', 'class' => ServiceClassEnum::SOFT,
            'match' => ['House Keeping', 'Housekeeping', 'Cleaning']],
        ServiceTypeEnum::PEST_CONTROL => ['en' => 'Pest Control', 'ar' => 'مكافحة آفات', 'code' => 'PST', 'class' => ServiceClassEnum::SOFT],
        ServiceTypeEnum::LANDSCAPE => ['en' => 'Landscape', 'ar' => 'تنسيق حدائق', 'code' => 'AGR', 'class' => ServiceClassEnum::SOFT,
            'match' => ['Agriculture', 'Landscape']],
        ServiceTypeEnum::SECURITY => ['en' => 'Security', 'ar' => 'أمن', 'code' => 'SEC', 'class' => ServiceClassEnum::SOFT],
        ServiceTypeEnum::TRANSPORTATION => ['en' => 'Transportation', 'ar' => 'نقل', 'code' => 'TRN', 'class' => ServiceClassEnum::SOFT],
    ];

    /** @var array<int, array{en: string, ar: string}> */
    public const MAINTENANCE_CATEGORIES = [
        MaintenanceCategoryEnum::CIVIL => ['en' => 'Civil', 'ar' => 'مدني'],
        MaintenanceCategoryEnum::ELECTRICAL => ['en' => 'Electrical', 'ar' => 'كهرباء'],
        MaintenanceCategoryEnum::MECHANICAL => ['en' => 'Mechanical', 'ar' => 'ميكانيكا'],
        MaintenanceCategoryEnum::PLUMBING => ['en' => 'Plumbing', 'ar' => 'سباكة'],
        MaintenanceCategoryEnum::FIRE_FIGHTING => ['en' => 'Fire Fighting', 'ar' => 'مكافحة حريق'],
        MaintenanceCategoryEnum::FIRE_ALARM => ['en' => 'Fire Alarm', 'ar' => 'إنذار حريق'],
        MaintenanceCategoryEnum::HVAC => ['en' => 'HVAC', 'ar' => 'تكييف وتبريد'],
    ];

    /**
     * The company's department for an old service type: the live department with one of the
     * type's English names (first name first, active first), otherwise the company's
     * Maintenance department. With $create, Maintenance is created when missing; without it,
     * the answer may be null.
     */
    public static function departmentId(int $companyId, int $serviceType, bool $create = true): ?int
    {
        $type = self::TYPES[$serviceType] ?? null;
        foreach ($type['match'] ?? ($type !== null ? [$type['en']] : []) as $name) {
            $id = self::findByName('departments', 'company_id', $companyId, $name, activeFirst: true);
            if ($id !== null) {
                return $id;
            }
        }

        return $create ? MaintenanceDepartment::id($companyId) : MaintenanceDepartment::find($companyId);
    }

    /**
     * The department's active category with the same English name as an old Maintenance
     * category, or null.
     */
    public static function categoryId(int $departmentId, ?int $maintenanceCategory): ?int
    {
        $name = self::MAINTENANCE_CATEGORIES[$maintenanceCategory ?? 0]['en'] ?? null;
        if ($name === null) {
            return null;
        }

        return DB::table('department_categories')
            ->where('department_id', $departmentId)
            ->where('active', true)
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = ?", [mb_strtolower($name)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('id');
    }

    private static function findByName(string $table, string $ownerColumn, int $ownerId, string $name, bool $activeFirst): ?int
    {
        $query = DB::table($table)
            ->where($ownerColumn, $ownerId)
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = ?", [mb_strtolower($name)]);

        if ($activeFirst) {
            $query->orderByDesc('active');
        }

        $id = $query->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }
}
