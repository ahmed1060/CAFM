<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * P1-30 (D2): company admins manage their own company's departments.
 * Adds only these permissions; roles changed on the Roles screen keep everything else.
 */
return new class () extends Migration {
    private const PERMISSIONS = [
        PermissionEnum::DEPARTMENTS_VIEW_DETAILS,
        PermissionEnum::DEPARTMENTS_CREATE,
        PermissionEnum::DEPARTMENTS_EDIT,
        PermissionEnum::DEPARTMENTS_DELETE,
    ];

    public function up(): void
    {
        RolePermissions::grant(UserRoleEnum::ADMIN, self::PERMISSIONS);
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::ADMIN, self::PERMISSIONS);
    }
};
