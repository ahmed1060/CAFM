<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Two decisions of Moez, Dec 26 (IC-20):
 *
 * - Asset categories and task groups were the super admin's by role. They are now permissions, which
 *   only the super admin has until someone gives them on the Roles screen.
 * - Technicians work in the app, which has no export: they lose the exports that came to them with
 *   the lists they see.
 */
return new class () extends Migration {
    private const NEW = [PermissionEnum::SETTINGS_MANAGE_CATEGORIES, PermissionEnum::SETTINGS_MANAGE_TASK_GROUPS];

    private const TECHNICIAN_EXPORTS = [
        PermissionEnum::COMPANIES_EXPORT,
        PermissionEnum::PPM_EXPORT,
        PermissionEnum::WORK_PERMITS_EXPORT,
    ];

    public function up(): void
    {
        if (! Role::query()->where('guard_name', 'web')->exists()) {
            return;
        }

        RolePermissions::grant(UserRoleEnum::SUPER_ADMIN, self::NEW);
        RolePermissions::revoke(UserRoleEnum::TECHNICIAN, self::TECHNICIAN_EXPORTS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('guard_name', 'web')->whereIn('name', self::NEW)->get()
            ->each(fn (Permission $permission) => $permission->delete());
        RolePermissions::grant(UserRoleEnum::TECHNICIAN, self::TECHNICIAN_EXPORTS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
