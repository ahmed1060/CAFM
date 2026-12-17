<?php

namespace Tests\Concerns;

use App\Models\Site;
use App\Models\User;
use App\Support\MaintenanceDepartment;

/**
 * P1-32 (D4): company admins and supervisors only see their own departments' work orders and
 * PPM plans, so fixtures put staff in the site company's Maintenance department, where PPM
 * plans land by default (D5).
 */
trait UsesMaintenanceDepartment
{
    protected function putInMaintenance(Site $site, User ...$users): int
    {
        $departmentId = MaintenanceDepartment::id((int) $site->company_id);

        foreach ($users as $user) {
            $user->assignedDepartments()->syncWithoutDetaching([$departmentId]);
        }

        return $departmentId;
    }
}
