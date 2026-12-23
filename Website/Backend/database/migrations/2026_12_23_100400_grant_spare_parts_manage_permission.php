<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * Owner decision (Dec 23): adding, changing and removing the parts of a machine, the parts catalog,
 * its import and its stock need `spare_parts.manage`. The owner gives it to the roles he chooses on
 * the Roles screen, so only the super admin gets it here. Only adds, never re-syncs a role (P1-03).
 */
return new class () extends Migration {
    public function up(): void
    {
        RolePermissions::grant(UserRoleEnum::SUPER_ADMIN, [PermissionEnum::SPARE_PARTS_MANAGE]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::SUPER_ADMIN, [PermissionEnum::SPARE_PARTS_MANAGE]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
