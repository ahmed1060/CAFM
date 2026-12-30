<?php

namespace Tests\Feature\Roles;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Support\RolePermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_fills_in_defaults_and_preserves_custom_grants(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $role = Role::findByName(UserRoleEnum::TECHNICIAN, 'web');
        $default = PermissionEnum::forTechnicianRole()[0];
        $custom = Permission::findOrCreate('test.custom_permission', 'web');
        $role->givePermissionTo($custom);
        $role->revokePermissionTo($default);

        $expected = [...PermissionEnum::forTechnicianRole(), $custom->name];
        for ($run = 0; $run < 2; $run++) {
            $this->seed(RolePermissionSeeder::class);
            $this->assertEqualsCanonicalizing($expected, $role->fresh()->permissions->pluck('name')->all());
        }
    }

    public function test_fresh_seed_matches_the_role_matrix(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $matrix = [
            UserRoleEnum::SUPER_ADMIN => [...PermissionEnum::all(), 'view system logs', 'onboarding'],
            UserRoleEnum::ADMIN => PermissionEnum::forAdminRole(),
            UserRoleEnum::SITE_MANAGER => PermissionEnum::forSiteManagerRole(),
            UserRoleEnum::SUPERVISOR => PermissionEnum::forSupervisorRole(),
            UserRoleEnum::STORE_KEEPER => PermissionEnum::forStoreKeeperRole(),
            UserRoleEnum::TECHNICIAN => PermissionEnum::forTechnicianRole(),
            UserRoleEnum::CLIENT_USER => PermissionEnum::forClientUserRole(),
        ];

        $this->assertEqualsCanonicalizing(array_keys($matrix), Role::where('guard_name', 'web')->pluck('name')->all());
        foreach ($matrix as $role => $permissions) {
            $this->assertEqualsCanonicalizing(
                array_values(array_unique($permissions)),
                Role::findByName($role, 'web')->permissions->pluck('name')->all(),
                $role,
            );
        }
    }

    public function test_reset_requires_an_explicit_option(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $role = Role::findByName(UserRoleEnum::TECHNICIAN, 'web');
        $custom = Permission::findOrCreate('test.custom_permission', 'web');
        $role->givePermissionTo($custom);

        $this->artisan('seed:roles')->assertSuccessful();
        $this->assertTrue($role->fresh()->hasPermissionTo($custom));

        $this->artisan('seed:roles', ['--reset' => true])->assertSuccessful();
        $this->assertEqualsCanonicalizing(
            PermissionEnum::forTechnicianRole(),
            $role->fresh()->permissions->pluck('name')->all(),
        );
    }

    public function test_migration_helper_changes_only_the_named_web_role_permissions(): void
    {
        $webRole = Role::findOrCreate(UserRoleEnum::TECHNICIAN, 'web');
        $otherGuardRole = Role::findOrCreate(UserRoleEnum::TECHNICIAN, 'api');
        $otherGuardRole->givePermissionTo(Permission::findOrCreate('test.target', 'api'));
        $webRole->givePermissionTo(Permission::findOrCreate('test.keep', 'web'));

        for ($run = 0; $run < 2; $run++) {
            RolePermissions::grant(UserRoleEnum::TECHNICIAN, ['test.target']);
        }
        $this->assertEqualsCanonicalizing(['test.keep', 'test.target'], $webRole->fresh()->permissions->pluck('name')->all());

        for ($run = 0; $run < 2; $run++) {
            RolePermissions::revoke(UserRoleEnum::TECHNICIAN, ['test.target', 'test.missing']);
        }
        $this->assertSame(['test.keep'], $webRole->fresh()->permissions->pluck('name')->all());
        $this->assertSame(['test.target'], $otherGuardRole->fresh()->permissions->pluck('name')->all());
        $this->assertDatabaseHas('permissions', ['name' => 'test.target', 'guard_name' => 'web']);

        RolePermissions::grant(UserRoleEnum::SUPERVISOR, ['test.target']);
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, ['test.target']);
        $this->assertDatabaseMissing('roles', ['name' => UserRoleEnum::SUPERVISOR, 'guard_name' => 'web']);
    }
}
