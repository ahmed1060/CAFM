<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * P1-29 follow-up (owner decision 2026-12-17): the company default SLA has its own permissions
 * instead of a role check. Access stays as it was: super admin and company admin view and edit,
 * site managers view only.
 */
return new class () extends Migration {
    private const BOTH = [PermissionEnum::DEFAULT_SLA_VIEW, PermissionEnum::DEFAULT_SLA_EDIT];

    public function up(): void
    {
        RolePermissions::grant(UserRoleEnum::SUPER_ADMIN, self::BOTH);
        RolePermissions::grant(UserRoleEnum::ADMIN, self::BOTH);
        RolePermissions::grant(UserRoleEnum::SITE_MANAGER, [PermissionEnum::DEFAULT_SLA_VIEW]);
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::SITE_MANAGER, [PermissionEnum::DEFAULT_SLA_VIEW]);
        RolePermissions::revoke(UserRoleEnum::ADMIN, self::BOTH);
        RolePermissions::revoke(UserRoleEnum::SUPER_ADMIN, self::BOTH);
    }
};
