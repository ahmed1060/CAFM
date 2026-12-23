<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * V7 S3 (decision Q1): approving, rejecting and issuing a spare part need `work_order_parts.approve`,
 * given to super admin, admin, site manager and supervisor. It can then be changed on the Roles screen.
 * Idempotent: it only adds, never re-syncs a role (DECISIONS R-mig).
 *
 * Written inline before P1-03's RolePermissions::grant() existed; it adds only, as the helper does.
 * Kept as it ran; new permission migrations use the helper.
 */
return new class () extends Migration {
    private const PERMISSION = 'work_order_parts.approve';

    private const ROLES = ['super_admin', 'admin', 'site_manager', 'supervisor'];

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
