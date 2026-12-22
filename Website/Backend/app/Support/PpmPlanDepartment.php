<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * P1-32 (plan 1.D step B3): the department rules for a PPM plan, shared by the plan form and
 * the plan import. The site is only known after the site is resolved, so this runs after the
 * form request.
 *
 * - A department is required.
 * - With a site: an active department of the site's company that the site offers.
 *   With no site (super admin only): any active department.
 * - Company admins and supervisors may only pick one of their own departments (D4).
 * - The category is optional and must be an active category of that department.
 */
final class PpmPlanDepartment
{
    /**
     * @return array<string, string> field => message, empty when everything is fine
     */
    public static function problems(?int $departmentId, ?int $categoryId, ?int $siteId, ?User $actor): array
    {
        if ($departmentId === null) {
            return ['department_id' => 'Choose a department.'];
        }

        $departmentRule = $siteId !== null ? ActiveExists::departmentAtSite($siteId) : ActiveExists::department(null);
        if (! self::passes($departmentId, $departmentRule)) {
            return ['department_id' => $siteId !== null
                ? 'Choose an active department that this site offers.'
                : 'Choose an active department.'];
        }

        if (WorkOrderVisibility::mustScopeByDepartment($actor)
            && ! in_array($departmentId, $actor->getAssignedDepartmentIds(), true)) {
            return ['department_id' => 'You can only choose one of your own departments.'];
        }

        if ($categoryId !== null && ! self::passes($categoryId, ActiveExists::departmentCategory($departmentId))) {
            return ['department_category_id' => 'Choose an active category of this department.'];
        }

        return [];
    }

    public static function assert(?int $departmentId, ?int $categoryId, ?int $siteId, ?User $actor): void
    {
        $problems = self::problems($departmentId, $categoryId, $siteId, $actor);

        if ($problems !== []) {
            throw ValidationException::withMessages($problems);
        }
    }

    private static function passes(int $id, $rule): bool
    {
        return Validator::make(['id' => $id], ['id' => [$rule]])->passes();
    }
}
