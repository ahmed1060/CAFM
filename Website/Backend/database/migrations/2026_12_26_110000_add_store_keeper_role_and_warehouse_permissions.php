<?php

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Warehouse, part 2 (step 5.1, decision Q1 of Dec 25): the Store Keeper role and the three warehouse
 * permissions.
 *
 * - The role is made on a database that already has its roles. A fresh install has none yet and gets
 *   them all, with their defaults, from the seeder.
 * - A role that manages the parts catalog could already count and receive, so it keeps doing so.
 * - The site manager sees the stock (Q5: they are told when a part must be reordered).
 *
 * Only adds, never re-syncs a role (P1-03).
 */
return new class () extends Migration {
    private const ALL = [PermissionEnum::WAREHOUSE_VIEW, PermissionEnum::WAREHOUSE_MOVE, PermissionEnum::WAREHOUSE_COUNT];

    public function up(): void
    {
        if (! Role::query()->where('guard_name', 'web')->exists()) {
            return;
        }

        $catalogRoles = Role::query()->where('guard_name', 'web')
            ->whereHas('permissions', fn ($q) => $q->where('name', PermissionEnum::SPARE_PARTS_MANAGE))
            ->pluck('name')->all();
        foreach (array_unique([UserRoleEnum::SUPER_ADMIN, ...$catalogRoles]) as $role) {
            RolePermissions::grant($role, self::ALL);
        }
        RolePermissions::grant(UserRoleEnum::SITE_MANAGER, [PermissionEnum::WAREHOUSE_VIEW]);

        Role::query()->firstOrCreate(['name' => UserRoleEnum::STORE_KEEPER, 'guard_name' => 'web']);
        RolePermissions::grant(UserRoleEnum::STORE_KEEPER, PermissionEnum::forStoreKeeperRole());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (Role::query()->where('guard_name', 'web')->pluck('name') as $role) {
            RolePermissions::revoke($role, self::ALL);
        }
        // Users of the role would be left with none: move them to another role first.
        $role = Role::query()->where(['name' => UserRoleEnum::STORE_KEEPER, 'guard_name' => 'web'])->first();
        if ($role && ! DB::table('model_has_roles')->where('role_id', $role->id)->exists()) {
            $role->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
