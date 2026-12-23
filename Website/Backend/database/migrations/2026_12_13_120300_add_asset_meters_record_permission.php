<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * V7 S4 (decision Q2): recording a machine's running-hours reading needs `asset_meters.record`,
 * given to super admin, admin, site manager, supervisor and technician. It can then be changed on
 * the Roles screen. Idempotent: it only adds, never re-syncs a role (DECISIONS R-mig).
 *
 * Written inline before P1-03's RolePermissions::grant() existed; it adds only, as the helper does.
 * Kept as it ran; new permission migrations use the helper.
 */
return new class () extends Migration {
    private const PERMISSION = 'asset_meters.record';

    private const ROLES = ['super_admin', 'admin', 'site_manager', 'supervisor', 'technician'];

    public function up(): void
    {
        DB::transaction(function () {
            $permission = Permission::findOrCreate(self::PERMISSION, 'web');
            foreach (self::ROLES as $roleName) {
                Role::where(['name' => $roleName, 'guard_name' => 'web'])->first()?->givePermissionTo($permission);
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where(['name' => self::PERMISSION, 'guard_name' => 'web'])->first()?->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
