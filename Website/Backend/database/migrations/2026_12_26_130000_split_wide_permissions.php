<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permissions that opened more than their name says are split (IC-20, Moez, Dec 26).
 *
 * Every role that could do a thing before can still do it after: each new permission goes to every
 * role that has the one it came out of. Taking it away is then a choice on the Roles screen.
 *
 * Only adds, never re-syncs a role (P1-03). A fresh install has no roles yet and gets its defaults
 * from the seeder.
 */
return new class () extends Migration {
    /** @var array<string, list<string>> new permission => the ones it came out of */
    private const SPLIT = [
        // The checklists' export needs ppm.create_plan, so its roles keep it too.
        PermissionEnum::PPM_EXPORT => [PermissionEnum::PPM_VIEW_LIST, PermissionEnum::PPM_CREATE_PLAN],
        PermissionEnum::COMPANIES_EXPORT => [PermissionEnum::COMPANIES_VIEW_LIST],
        PermissionEnum::INCIDENTS_EXPORT => [PermissionEnum::INCIDENTS_VIEW_LIST],
        PermissionEnum::WORK_PERMITS_EXPORT => [PermissionEnum::WORK_PERMITS_VIEW_LIST],
        PermissionEnum::SITES_DELETE_LOCATIONS => [PermissionEnum::SITES_EDIT],
        PermissionEnum::SITES_EDIT_SLA => [PermissionEnum::SITES_EDIT],
        PermissionEnum::ASSETS_MANAGE_LINES => [PermissionEnum::ASSETS_EDIT],
        PermissionEnum::SPARE_PARTS_DELETE => [PermissionEnum::SPARE_PARTS_MANAGE],
    ];

    public function up(): void
    {
        if (! Role::query()->where('guard_name', 'web')->exists()) {
            return;
        }

        foreach (self::SPLIT as $new => $sources) {
            $roles = Role::query()->where('guard_name', 'web')
                ->whereHas('permissions', fn ($q) => $q->whereIn('name', $sources))
                ->pluck('name')->all();
            foreach (array_unique([UserRoleEnum::SUPER_ADMIN, ...$roles]) as $role) {
                RolePermissions::grant($role, [$new]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // The older code asks only for the permission each came out of, which the roles still have.
        Permission::query()->where('guard_name', 'web')->whereIn('name', array_keys(self::SPLIT))->get()
            ->each(fn (Permission $permission) => $permission->delete());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
