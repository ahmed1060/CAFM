<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    private const GUARD = 'web';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (UserRoleEnum::all() as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => self::GUARD]);
        }

        $viewSystemLogs = Permission::firstOrCreate(
            ['name' => 'view system logs', 'guard_name' => 'web']
        );

        // Frontend-only permission (not used by backend authorization rules).
        Permission::firstOrCreate(['name' => 'onboarding', 'guard_name' => self::GUARD]);

        $superAdmin = Role::query()->where('name', UserRoleEnum::SUPER_ADMIN)->where('guard_name', 'web')->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo($viewSystemLogs);
        }

        foreach (PermissionEnum::all() as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        $allPermissions = Permission::query()->where('guard_name', self::GUARD)->get();

        Role::query()->where('name', UserRoleEnum::SUPER_ADMIN)->where('guard_name', self::GUARD)->first()
            ?->syncPermissions($allPermissions);

        $this->syncRolePermissions(UserRoleEnum::ADMIN, PermissionEnum::forAdminRole());
        $this->syncRolePermissions(UserRoleEnum::SITE_MANAGER, PermissionEnum::forSiteManagerRole());

        $this->syncRolePermissions(UserRoleEnum::SUPERVISOR, PermissionEnum::forSupervisorRole());
        $this->syncRolePermissions(UserRoleEnum::TECHNICIAN, PermissionEnum::forTechnicianRole());
        $this->syncRolePermissions(UserRoleEnum::CLIENT_USER, PermissionEnum::forClientUserRole());

        $this->command->info('Roles and permissions synced successfully.');
    }

    /**
     * @param  list<string>  $permissionNames
     */
    private function syncRolePermissions(string $roleName, array $permissionNames): void
    {
        $role = Role::query()->where('name', $roleName)->where('guard_name', self::GUARD)->first();
        if (! $role) {
            return;
        }

        $permissions = Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', $permissionNames)
            ->get();

        $role->syncPermissions($permissions);
    }
}
