<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Owner decision (Dec 22): `mobile.access` lets a role sign in to and use the mobile app. Every
 * existing role gets it, so nobody loses the app; an admin can then turn it off per role on the
 * Roles screen. Only adds, never re-syncs a role (P1-03).
 */
return new class () extends Migration {
    public function up(): void
    {
        foreach (UserRoleEnum::all() as $role) {
            RolePermissions::grant($role, [PermissionEnum::MOBILE_ACCESS]);
        }
    }

    public function down(): void
    {
        foreach (UserRoleEnum::all() as $role) {
            RolePermissions::revoke($role, [PermissionEnum::MOBILE_ACCESS]);
        }
    }
};
