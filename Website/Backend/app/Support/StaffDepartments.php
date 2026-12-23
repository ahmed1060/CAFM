<?php

namespace App\Support;

use App\Enums\UserRoleEnum;
use Illuminate\Support\Facades\DB;

/**
 * P1-29 (INT-08): company admins, supervisors and technicians must belong to at least one
 * live department, or the requests they should see and work on fall through the gaps.
 */
class StaffDepartments
{
    public const MESSAGE = 'Admins, supervisors and technicians must belong to at least one department.';

    /** @var string[] */
    public const ROLES = [UserRoleEnum::ADMIN, UserRoleEnum::SUPERVISOR, UserRoleEnum::TECHNICIAN];

    public static function needsDepartment(?string $role): bool
    {
        return $role !== null && in_array($role, self::ROLES, true);
    }

    /**
     * Department ids in a create/update payload, or null when the payload does not touch departments.
     *
     * @return int[]|null
     */
    public static function fromPayload(array $data): ?array
    {
        if (array_key_exists('department_ids', $data)) {
            return array_values(array_filter(array_map('intval', (array) ($data['department_ids'] ?? []))));
        }

        if (array_key_exists('department_id', $data)) {
            return ($data['department_id'] !== null && $data['department_id'] !== '')
                ? [(int) $data['department_id']]
                : [];
        }

        return null;
    }

    /**
     * The user's live departments today (pivot plus the legacy column).
     *
     * @return int[]
     */
    public static function current(int $userId): array
    {
        $pivot = DB::table('department_user')
            ->join('departments', 'departments.id', '=', 'department_user.department_id')
            ->whereNull('departments.deleted_at')
            ->where('department_user.user_id', $userId)
            ->pluck('departments.id')
            ->all();

        $legacy = DB::table('users')
            ->join('departments', 'departments.id', '=', 'users.department_id')
            ->whereNull('departments.deleted_at')
            ->where('users.id', $userId)
            ->pluck('departments.id')
            ->all();

        return array_values(array_unique(array_map('intval', array_merge($pivot, $legacy))));
    }
}
