<?php

namespace App\Support;

use App\Enums\AssetCriticalityEnum;
use App\Enums\AssetDomainEnum;
use App\Enums\AssetStatusEnum;
use App\Enums\CompanyIndustryEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\IncidentTypeEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MaintenanceCategoryEnum;
use App\Enums\MeterReadingSourceEnum;
use App\Enums\PpmHoldReasonEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\SparePartClassEnum;
use App\Enums\StockMovementTypeEnum;
use App\Enums\UnitStatusEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Enums\WorkOrderPartStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Enums\WorkPermitWorkTypeEnum;

/**
 * The fixed lists (statuses, types, priorities …) the web and the mobile app read from
 * GET /meta/enums, so a value added here reaches both without a new build (CLS-12, IC-15).
 *
 * The enum classes stay the only place a value is defined. A group's name is a contract with
 * the apps: add groups, never rename one. Lists people edit (roles, departments, asset
 * categories) have their own endpoints and don't belong here.
 */
class EnumCatalog
{
    private const GROUPS = [
        'asset_criticality' => AssetCriticalityEnum::class,
        'asset_domain' => AssetDomainEnum::class,
        'asset_status' => AssetStatusEnum::class,
        'company_industry' => CompanyIndustryEnum::class,
        'company_type' => CompanyTypeEnum::class,
        'contract_type' => ContractTypeEnum::class,
        'frequency' => FrequencyEnum::class,
        'incident_classification' => IncidentClassificationEnum::class,
        'incident_severity' => IncidentSeverityEnum::class,
        'incident_status' => IncidentStatusEnum::class,
        'incident_type' => IncidentTypeEnum::class,
        'industrial_level' => IndustrialLevelEnum::class,
        'maintenance_category' => MaintenanceCategoryEnum::class,
        'meter_reading_source' => MeterReadingSourceEnum::class,
        'ppm_hold_reason' => PpmHoldReasonEnum::class,
        'ppm_plan_status' => PpmPlanStatusEnum::class,
        'safety_category' => SafetyCategoryEnum::class,
        'service_class' => ServiceClassEnum::class,
        'stock_movement_type' => StockMovementTypeEnum::class,
        'service_type' => ServiceTypeEnum::class,
        'site_domain' => SiteDomainEnum::class,
        'site_status' => SiteStatusEnum::class,
        'site_type' => SiteTypeEnum::class,
        'spare_part_class' => SparePartClassEnum::class,
        'unit_status' => UnitStatusEnum::class,
        'user_status' => UserStatusEnum::class,
        'work_order_part_status' => WorkOrderPartStatusEnum::class,
        'work_order_priority' => WorkOrderPriorityEnum::class,
        'work_order_status' => WorkOrderStatusEnum::class,
        'work_order_type' => WorkOrderTypeEnum::class,
        'work_permit_work_type' => WorkPermitWorkTypeEnum::class,
        'working_hours_type' => WorkingHoursTypeEnum::class,
    ];

    /** @return array<string, class-string> */
    public static function groups(): array
    {
        return self::GROUPS;
    }

    /**
     * Every group with its values in order. `ar` repeats the English label where the enum has no
     * Arabic one; the apps show their own translation first and use this for values they don't know.
     *
     * @return array<string, list<array{id: int|string, name: array{en: string, ar: string}}>>
     */
    public static function all(): array
    {
        return array_map(self::values(...), self::GROUPS);
    }

    /**
     * @param  class-string  $enum
     * @return list<array{id: int|string, name: array{en: string, ar: string}}>
     */
    private static function values(string $enum): array
    {
        $english = $enum::labels();
        $arabic = method_exists($enum, 'labelsAr') ? $enum::labelsAr() : [];

        return array_map(fn (int|string $id): array => [
            'id' => $id,
            'name' => [
                'en' => $english[$id] ?? (string) $id,
                'ar' => $arabic[$id] ?? $english[$id] ?? (string) $id,
            ],
        ], $enum::all());
    }
}
