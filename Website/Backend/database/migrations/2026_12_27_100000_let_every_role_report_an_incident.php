<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Every role can report an incident (IC-21, Moez, Dec 27). The technician and the store keeper
 * could not; the others get it back if it was taken from them. The store keeper also sees the
 * incident list, because the web's form is opened from it.
 *
 * Only adds, never re-syncs a role (P1-03).
 */
return new class () extends Migration {
    private const STORE_KEEPER_VIEW = [PermissionEnum::INCIDENTS_VIEW_LIST, PermissionEnum::INCIDENTS_VIEW_DETAILS];

    public function up(): void
    {
        foreach (UserRoleEnum::all() as $role) {
            RolePermissions::grant($role, [PermissionEnum::INCIDENTS_CREATE]);
        }

        RolePermissions::grant(UserRoleEnum::STORE_KEEPER, self::STORE_KEEPER_VIEW);
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::STORE_KEEPER, [PermissionEnum::INCIDENTS_CREATE, ...self::STORE_KEEPER_VIEW]);
        RolePermissions::revoke(UserRoleEnum::TECHNICIAN, [PermissionEnum::INCIDENTS_CREATE]);
    }
};
