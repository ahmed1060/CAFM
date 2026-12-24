<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * CC-23 (owner decision 2026-12-24): the supervisor, not the admin, approves or rejects a PPM hold
 * and its extension. Super admin keeps every permission.
 */
return new class () extends Migration {
    public function up(): void
    {
        RolePermissions::grant(UserRoleEnum::SUPER_ADMIN, [PermissionEnum::PPM_HOLDS_DECIDE]);
        RolePermissions::grant(UserRoleEnum::SUPERVISOR, [PermissionEnum::PPM_HOLDS_DECIDE]);
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::PPM_HOLDS_DECIDE]);
        RolePermissions::revoke(UserRoleEnum::SUPER_ADMIN, [PermissionEnum::PPM_HOLDS_DECIDE]);
    }
};
