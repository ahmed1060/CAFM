<?php

namespace App\Http\Requests\Concerns;

use App\Enums\ServiceTypeEnum;
use App\Models\DepartmentCategory;
use App\Models\Site;
use App\Support\LegacyServiceTypes;

/**
 * P1-31 (D1): app versions already installed still send `service_type` and
 * `maintenance_category`. When a request has no `department_id` (or no
 * `department_category_id`), the old values are mapped to the company's department and
 * category with the same name, else to Maintenance. New values always win.
 */
trait MapsLegacyServiceType
{
    /** True when department_id came from an old app's service_type. */
    protected bool $departmentFromServiceType = false;

    protected function mapLegacyServiceType(?int $siteId, ?int $currentDepartmentId = null): void
    {
        $departmentId = $this->filled('department_id') ? (int) $this->input('department_id') : null;

        $serviceType = $this->input('service_type');
        if ($departmentId === null && $siteId !== null && is_numeric($serviceType)
            && in_array((int) $serviceType, ServiceTypeEnum::all(), true)) {
            $companyId = Site::withoutGlobalScopes()->whereKey($siteId)->value('company_id');
            if ($companyId !== null) {
                $departmentId = LegacyServiceTypes::departmentId((int) $companyId, (int) $serviceType);
                $this->merge(['department_id' => $departmentId]);
                $this->departmentFromServiceType = true;
            }
        }

        $category = $this->input('maintenance_category');
        $categoryDepartment = $departmentId ?? $currentDepartmentId;
        if (! $this->filled('department_category_id') && $categoryDepartment !== null && is_numeric($category)) {
            $categoryId = LegacyServiceTypes::categoryId($categoryDepartment, (int) $category);
            if ($categoryId !== null) {
                $this->merge(['department_category_id' => $categoryId]);
            }
        }
    }

    /**
     * P1-31 (D1): a department with active categories needs one picked (as Maintenance always
     * needed a category). Old apps are not held to it: their service type may land on a
     * department with categories they never showed, and their category may have no match.
     */
    protected function needsCategory(?int $departmentId): bool
    {
        if ($departmentId === null || $this->departmentFromServiceType
            || $this->filled('department_category_id') || $this->filled('maintenance_category')) {
            return false;
        }

        return DepartmentCategory::query()
            ->where('department_id', $departmentId)
            ->where('active', true)
            ->exists();
    }

    /**
     * The old rule for old apps (P1-29 WO-04d): Maintenance sent as a service type still needs
     * a maintenance_category.
     */
    protected function legacyMaintenanceCategoryMissing(): bool
    {
        return $this->departmentFromServiceType
            && (int) $this->input('service_type') === ServiceTypeEnum::MAINTENANCE
            && ! $this->filled('maintenance_category')
            && ! $this->filled('department_category_id');
    }
}
