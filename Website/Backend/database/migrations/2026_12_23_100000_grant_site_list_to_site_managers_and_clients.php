<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Owner, 7 Dec 2026: the request form asks for a site, so site managers and clients need the site
 * list. The list holds only the sites they can access. Adds this permission and nothing else.
 */
return new class () extends Migration {
    private const ROLES = [UserRoleEnum::SITE_MANAGER, UserRoleEnum::CLIENT_USER];

    public function up(): void
    {
        foreach (self::ROLES as $role) {
            RolePermissions::grant($role, [PermissionEnum::SITES_VIEW_LIST]);
        }
    }

    public function down(): void
    {
        foreach (self::ROLES as $role) {
            RolePermissions::revoke($role, [PermissionEnum::SITES_VIEW_LIST]);
        }
    }
};
