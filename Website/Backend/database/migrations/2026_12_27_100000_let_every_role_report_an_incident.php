<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Every role can report an incident (IC-21, Moez, Dec 27). The technician could not; the others
 * get it back if it was taken from them. (The Industrial version's store keeper does not exist here.)
 *
 * Only adds, never re-syncs a role (P1-03).
 */
return new class () extends Migration {
    public function up(): void
    {
        foreach (UserRoleEnum::all() as $role) {
            RolePermissions::grant($role, [PermissionEnum::INCIDENTS_CREATE]);
        }
    }

    public function down(): void
    {
        RolePermissions::revoke(UserRoleEnum::TECHNICIAN, [PermissionEnum::INCIDENTS_CREATE]);
    }
};
