<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * P1-18 (D6): one execute permission for correctives and PPMs, plus acting on behalf.
 * Adds only these permissions; roles changed on the Roles screen keep everything else.
 */
return new class () extends Migration {
    public function up(): void
    {
        foreach ([UserRoleEnum::TECHNICIAN, UserRoleEnum::SUPERVISOR, UserRoleEnum::SITE_MANAGER, UserRoleEnum::ADMIN] as $role) {
            RolePermissions::grant($role, [PermissionEnum::WORK_ORDERS_EXECUTE]);
        }

        foreach ([UserRoleEnum::SUPERVISOR, UserRoleEnum::SITE_MANAGER, UserRoleEnum::ADMIN] as $role) {
            RolePermissions::grant($role, [PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF]);
        }

        foreach ([UserRoleEnum::SUPERVISOR, UserRoleEnum::SITE_MANAGER] as $role) {
            RolePermissions::grant($role, [PermissionEnum::WORK_ORDERS_ASSIGN]);
        }
    }

    public function down(): void
    {
        foreach ([UserRoleEnum::TECHNICIAN, UserRoleEnum::SUPERVISOR, UserRoleEnum::SITE_MANAGER, UserRoleEnum::ADMIN] as $role) {
            RolePermissions::revoke($role, [PermissionEnum::WORK_ORDERS_EXECUTE, PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF]);
        }
        // work_orders.assign is left in place: supervisors and site managers already had it in production.
    }
};
