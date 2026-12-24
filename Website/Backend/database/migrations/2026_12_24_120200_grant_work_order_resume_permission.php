<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * CC-24 (owner decision 2026-12-24): resuming work on hold, PPM or corrective, is a permission of its
 * own, and the technician doesn't have it. Other roles can be given it on the role permissions page.
 */
return new class () extends Migration {
    public function up(): void
    {
        RolePermissions::grant(UserRoleEnum::SUPER_ADMIN, [PermissionEnum::WORK_ORDERS_RESUME]);
        RolePermissions::grant(UserRoleEnum::SUPERVISOR, [PermissionEnum::WORK_ORDERS_RESUME]);
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::WORK_ORDERS_RESUME]);
        RolePermissions::revoke(UserRoleEnum::SUPER_ADMIN, [PermissionEnum::WORK_ORDERS_RESUME]);
    }
};
