<?php

namespace Tests\Feature\Mobile;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\Site;
use App\Models\User;
use App\Support\RolePermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Owner decision (Dec 22): the supervisor and site manager home APIs go by permission, not role
 * name, so a role with the right permissions gets a working mobile home.
 * Then ("صلاحية لكل هوم"): each home has its own switch, so a role calls only the home it was given.
 * - supervisor/*: mobile.supervisor_home + work_orders.assign; analytics also needs analytics.view.
 * - manager/home: mobile.site_manager_home + dashboard.home.view + assets.view_list + ppm.view_list.
 * - manager/analytics: mobile.site_manager_home + analytics.view + work_orders.assign.
 */
class HomeByPermissionTest extends TestCase
{
    use RefreshDatabase;

    private const SUPERVISOR_PATHS = [
        '/api/v1/supervisor/profile',
        '/api/v1/supervisor/dashboard',
        '/api/v1/supervisor/home',
        '/api/v1/supervisor/tasks',
        '/api/v1/supervisor/members',
        '/api/v1/supervisor/analytics',
    ];

    private const MANAGER_PATHS = [
        '/api/v1/manager/home',
        '/api/v1/manager/analytics',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_the_roles_that_had_these_homes_keep_them(): void
    {
        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SUPERVISOR));
        foreach (self::SUPERVISOR_PATHS as $path) {
            $this->getJson($path)->assertOk();
        }

        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SITE_MANAGER));
        foreach (self::MANAGER_PATHS as $path) {
            $this->getJson($path)->assertOk();
        }
    }

    public function test_technicians_and_client_users_stay_out(): void
    {
        foreach ([UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER] as $role) {
            Sanctum::actingAs($this->userWithRole($role));
            foreach ([...self::SUPERVISOR_PATHS, ...self::MANAGER_PATHS] as $path) {
                $this->getJson($path)->assertForbidden();
            }
        }
    }

    public function test_a_new_role_with_the_permissions_gets_both_homes(): void
    {
        Role::create(['name' => 'shift_lead', 'guard_name' => 'web']);
        RolePermissions::grant('shift_lead', [
            PermissionEnum::MOBILE_SUPERVISOR_HOME,
            PermissionEnum::MOBILE_SITE_MANAGER_HOME,
            PermissionEnum::WORK_ORDERS_ASSIGN,
            PermissionEnum::ANALYTICS_VIEW,
            PermissionEnum::DASHBOARD_HOME_VIEW,
            PermissionEnum::ASSETS_VIEW_LIST,
            PermissionEnum::PPM_VIEW_LIST,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Sanctum::actingAs($this->userWithRole('shift_lead'));
        foreach ([...self::SUPERVISOR_PATHS, ...self::MANAGER_PATHS] as $path) {
            $this->getJson($path)->assertOk();
        }
        $this->getJson('/api/v1/supervisor/profile')->assertJsonPath('role', 'Shift Lead');
    }

    public function test_taking_the_permission_away_closes_the_home_for_its_usual_role(): void
    {
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::WORK_ORDERS_ASSIGN]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SUPERVISOR));
        $this->getJson('/api/v1/supervisor/home')->assertForbidden();
    }

    public function test_supervisor_analytics_also_needs_analytics_view(): void
    {
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::ANALYTICS_VIEW]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SUPERVISOR));
        $this->getJson('/api/v1/supervisor/analytics')->assertForbidden();
        $this->getJson('/api/v1/supervisor/home')->assertOk();
    }

    public function test_each_role_calls_only_its_own_home(): void
    {
        // Supervisor holds the data permissions of the manager home, but not its switch.
        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SUPERVISOR));
        foreach (self::MANAGER_PATHS as $path) {
            $this->getJson($path)->assertForbidden();
        }

        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SITE_MANAGER));
        foreach (self::SUPERVISOR_PATHS as $path) {
            $this->getJson($path)->assertForbidden();
        }
    }

    public function test_the_switch_alone_does_not_open_a_home(): void
    {
        Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        RolePermissions::grant('viewer', [
            PermissionEnum::MOBILE_SUPERVISOR_HOME,
            PermissionEnum::MOBILE_SITE_MANAGER_HOME,
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Sanctum::actingAs($this->userWithRole('viewer'));
        foreach ([...self::SUPERVISOR_PATHS, ...self::MANAGER_PATHS] as $path) {
            $this->getJson($path)->assertForbidden();
        }
    }

    public function test_turning_off_the_switch_closes_the_home(): void
    {
        RolePermissions::revoke(UserRoleEnum::SITE_MANAGER, [PermissionEnum::MOBILE_SITE_MANAGER_HOME]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Sanctum::actingAs($this->userWithRole(UserRoleEnum::SITE_MANAGER));
        foreach (self::MANAGER_PATHS as $path) {
            $this->getJson($path)->assertForbidden();
        }
    }

    public function test_the_migration_gives_each_home_to_its_role_only(): void
    {
        $migration = require database_path('migrations/2026_12_22_110000_grant_mobile_home_permissions.php');
        RolePermissions::revoke(UserRoleEnum::SUPERVISOR, [PermissionEnum::MOBILE_SUPERVISOR_HOME]);
        RolePermissions::revoke(UserRoleEnum::SITE_MANAGER, [PermissionEnum::MOBILE_SITE_MANAGER_HOME]);

        $migration->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue(Role::findByName(UserRoleEnum::SUPERVISOR, 'web')->hasPermissionTo(PermissionEnum::MOBILE_SUPERVISOR_HOME));
        $this->assertTrue(Role::findByName(UserRoleEnum::SITE_MANAGER, 'web')->hasPermissionTo(PermissionEnum::MOBILE_SITE_MANAGER_HOME));
        foreach ([UserRoleEnum::ADMIN, UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER] as $role) {
            $r = Role::findByName($role, 'web');
            $this->assertFalse($r->hasPermissionTo(PermissionEnum::MOBILE_SUPERVISOR_HOME), $role);
            $this->assertFalse($r->hasPermissionTo(PermissionEnum::MOBILE_SITE_MANAGER_HOME), $role);
        }
    }

    private function userWithRole(string $role): User
    {
        $site = Site::factory()->create();
        $user = User::factory()->create(['current_site_id' => $site->id]);
        $user->assignRole($role);

        return $user->fresh();
    }
}
