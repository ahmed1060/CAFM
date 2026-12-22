<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissions
{
    private const GUARD = 'web';

    /**
     * @param  list<string>  $permissionNames
     */
    public static function grant(string $roleName, array $permissionNames): void
    {
        DB::transaction(function () use ($roleName, $permissionNames) {
            $role = self::existingRole($roleName);
            if ($role === null) {
                return;
            }

            $permissions = [];
            foreach ($permissionNames as $name) {
                $permissions[] = Permission::findOrCreate($name, self::GUARD);
            }

            $role->givePermissionTo($permissions);
        }, 3);
    }

    /**
     * @param  list<string>  $permissionNames
     */
    public static function revoke(string $roleName, array $permissionNames): void
    {
        DB::transaction(function () use ($roleName, $permissionNames) {
            $role = self::existingRole($roleName);
            if ($role === null) {
                return;
            }

            foreach ($role->permissions()->whereIn('name', $permissionNames)->get() as $permission) {
                $role->revokePermissionTo($permission);
            }
        }, 3);
    }

    private static function existingRole(string $roleName): ?Role
    {
        // Fresh installs receive current defaults from the seeder after migrations run.
        return Role::where(['name' => $roleName, 'guard_name' => self::GUARD])->lockForUpdate()->first();
    }
}
