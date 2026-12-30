<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    private const GUARD = 'web';

    public function run(bool $reset = false): void
    {
        DB::transaction(function () use ($reset) {
            $sync = $reset || ! Role::where('guard_name', self::GUARD)->exists();

            // Onboarding is consumed by the frontend only.
            foreach (['view system logs', 'onboarding', ...PermissionEnum::all()] as $name) {
                Permission::findOrCreate($name, self::GUARD);
            }

            $permissions = Permission::where('guard_name', self::GUARD)->get();
            $defaults = [
                UserRoleEnum::SUPER_ADMIN => $permissions->pluck('name')->all(),
                UserRoleEnum::ADMIN => PermissionEnum::forAdminRole(),
                UserRoleEnum::SITE_MANAGER => PermissionEnum::forSiteManagerRole(),
                UserRoleEnum::SUPERVISOR => PermissionEnum::forSupervisorRole(),
                UserRoleEnum::STORE_KEEPER => PermissionEnum::forStoreKeeperRole(),
                UserRoleEnum::TECHNICIAN => PermissionEnum::forTechnicianRole(),
                UserRoleEnum::CLIENT_USER => PermissionEnum::forClientUserRole(),
            ];

            foreach ($defaults as $roleName => $permissionNames) {
                $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => self::GUARD]);
                $rolePermissions = $permissions->whereIn('name', $permissionNames);

                if ($sync) {
                    $role->syncPermissions($rolePermissions);
                } else {
                    // Spatie attaches only the difference from the role's existing grants.
                    $role->givePermissionTo($rolePermissions);
                }
            }
        }, 3);

        $this->command?->info($reset ? 'Built-in role permissions reset.' : 'Role permission defaults applied.');
    }
}
