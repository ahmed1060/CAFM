<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Owner decision (Dec 22, "صلاحية لكل هوم"): each mobile home has its own permission. The roles
 * that use each home today keep it: supervisor gets mobile.supervisor_home, site manager gets
 * mobile.site_manager_home. Other roles start without them; an admin can switch them on in the
 * Roles screen. Only adds, never re-syncs a role (P1-03).
 */
return new class () extends Migration {
    public function up(): void
    {
        RolePermissions::grant(UserRoleEnum::SUPERVISOR, [PermissionEnum::MOBILE_SUPERVISOR_HOME]);
        RolePermissions::grant(UserRoleEnum::SITE_MANAGER, [PermissionEnum::MOBILE_SITE_MANAGER_HOME]);
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::MOBILE_SUPERVISOR_HOME]);
        RolePermissions::revoke(UserRoleEnum::SITE_MANAGER, [PermissionEnum::MOBILE_SITE_MANAGER_HOME]);
    }
};
