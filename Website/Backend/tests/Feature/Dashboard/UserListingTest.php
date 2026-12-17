<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

/**
 * Tests for UserController::index() and UserController::stats().
 *
 * Only roles with `users.view_list` permission (admin, site_manager, super_admin)
 * may call these endpoints. The tests use admin as the primary auth user because:
 * - supervisor/technician/client_user do NOT have `users.view_list`
 * - admin and site_manager do have it, and are scoped to their own sites
 * - super_admin is tested separately for the "sees all" cases
 */
class UserListingTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function createSite(string $name = 'Site A'): Site
    {
        $company = Company::query()->create([
            'name' => $name . ' Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function createUser(string $role, Site $site, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ], $attrs));

        $user->assignRole($role);

        // The default admin role no longer includes users.view_list (aligned with production roles,
        // 2026-11-26). These tests cover the listing's site scoping, so grant it explicitly.
        if ($role === UserRoleEnum::ADMIN) {
            $user->givePermissionTo(PermissionEnum::USERS_VIEW_LIST);
        }

        $user->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }

    // -----------------------------------------------------------------------
    // index — role filter
    // -----------------------------------------------------------------------

    public function test_index_returns_all_site_users_when_no_role_filter(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();

        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $tech = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $client = $this->createUser(UserRoleEnum::CLIENT_USER, $site);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users');
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($admin->id, $returnedIds, 'Admin should be in the list');
        $this->assertContains($tech->id, $returnedIds, 'Technician should be in the list');
        $this->assertContains($client->id, $returnedIds, 'Client user should be in the list');
    }

    public function test_index_filters_by_technician_role(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();

        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $tech1 = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $tech2 = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $client = $this->createUser(UserRoleEnum::CLIENT_USER, $site);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=technician');
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($tech1->id, $returnedIds);
        $this->assertContains($tech2->id, $returnedIds);
        $this->assertNotContains($admin->id, $returnedIds);
        $this->assertNotContains($client->id, $returnedIds);
    }

    public function test_index_filters_by_client_user_role(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();

        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $tech = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $client = $this->createUser(UserRoleEnum::CLIENT_USER, $site);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=client_user');
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($client->id, $returnedIds);
        $this->assertNotContains($tech->id, $returnedIds);
        $this->assertNotContains($admin->id, $returnedIds);
    }

    public function test_index_filters_by_admin_role(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();

        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $tech = $this->createUser(UserRoleEnum::TECHNICIAN, $site);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=admin');
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($admin->id, $returnedIds);
        $this->assertNotContains($tech->id, $returnedIds);
    }

    public function test_index_with_unknown_role_is_ignored_and_returns_all_site_users(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $this->createUser(UserRoleEnum::TECHNICIAN, $site);

        Sanctum::actingAs($admin);

        // An invalid/unknown role value is silently ignored — no role filter applied.
        $response = $this->getJson('/api/v1/users?role=non_existent_role');
        $response->assertOk();

        // Returns all users in the site (admin + technician = 2), not empty.
        $this->assertCount(2, $response->json('data'));
    }

    // -----------------------------------------------------------------------
    // index — site scoping
    // -----------------------------------------------------------------------

    public function test_non_super_admin_cannot_see_users_from_other_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $admin = $this->createUser(UserRoleEnum::ADMIN, $siteA);
        $otherTech = $this->createUser(UserRoleEnum::TECHNICIAN, $siteB);

        Sanctum::actingAs($admin);

        $returnedIds = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('id')->all();

        $this->assertContains($admin->id, $returnedIds);
        $this->assertNotContains($otherTech->id, $returnedIds, 'Users from other sites must not be visible');
    }

    public function test_super_admin_sees_users_from_all_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $super = $this->createUser(UserRoleEnum::SUPER_ADMIN, $siteA);
        $tech = $this->createUser(UserRoleEnum::TECHNICIAN, $siteB);

        Sanctum::actingAs($super);

        $returnedIds = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('id')->all();

        $this->assertContains($tech->id, $returnedIds, 'Super admin should see users from other sites');
    }

    public function test_super_admin_is_hidden_from_non_super_admin_listing(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $superAdmin = $this->createUser(UserRoleEnum::SUPER_ADMIN, $site);

        Sanctum::actingAs($admin);

        $returnedIds = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))->pluck('id')->all();

        $this->assertNotContains($superAdmin->id, $returnedIds, 'Super admins must not appear in non-super-admin listings');
    }

    public function test_non_super_admin_requesting_super_admin_role_returns_empty(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=super_admin');
        $response->assertOk();
        $this->assertCount(0, $response->json('data'));
    }

    public function test_admin_can_filter_technicians_scoped_to_own_site(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $admin = $this->createUser(UserRoleEnum::ADMIN, $siteA);
        $techA = $this->createUser(UserRoleEnum::TECHNICIAN, $siteA);
        $techB = $this->createUser(UserRoleEnum::TECHNICIAN, $siteB);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=technician');
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($techA->id, $returnedIds, 'Own-site technician must appear');
        $this->assertNotContains($techB->id, $returnedIds, 'Other-site technician must not appear');
    }

    public function test_filter_by_site_id_limits_to_that_site(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $admin = $this->createUser(UserRoleEnum::ADMIN, $siteA);
        // Give admin access to siteB as well
        $admin->assignedSites()->syncWithoutDetaching([
            $siteB->id => ['is_primary' => false, 'joined_at' => now()],
        ]);

        $techA = $this->createUser(UserRoleEnum::TECHNICIAN, $siteA);
        $techB = $this->createUser(UserRoleEnum::TECHNICIAN, $siteB);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?site_id=' . $siteB->id);
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($techB->id, $returnedIds);
        $this->assertNotContains($techA->id, $returnedIds);
    }

    public function test_filter_by_unauthorized_site_id_returns_403(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $admin = $this->createUser(UserRoleEnum::ADMIN, $siteA);

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/users?site_id=' . $siteB->id)->assertForbidden();
    }

    public function test_user_with_only_current_site_id_appears_via_legacy_fallback(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);

        // Legacy technician: only has current_site_id, NO site_memberships row.
        $legacyTech = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $legacyTech->assignRole(UserRoleEnum::TECHNICIAN);
        // Intentionally skip syncing site membership.
        $legacyTech->assignedSites()->detach();

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=technician');
        $response->assertOk();

        $returnedIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($legacyTech->id, $returnedIds, 'Legacy user with only current_site_id must still appear');
    }

    // -----------------------------------------------------------------------
    // stats endpoint
    // -----------------------------------------------------------------------

    public function test_stats_returns_correct_counts_for_own_site(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();

        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $this->createUser(UserRoleEnum::CLIENT_USER, $site);

        Sanctum::actingAs($admin);

        // stats endpoint returns data flat (no 'data' wrapper).
        $data = $this->getJson('/api/v1/users/stats')->assertOk()->json();

        // 1 admin + 2 technicians + 1 client = 4 (super_admins excluded from non-SA listings)
        $this->assertEquals(4, $data['total_users'], '1 admin + 2 technicians + 1 client = 4');
        $this->assertEquals(2, $data['technicians']);
        $this->assertEquals(1, $data['clients']);
        $this->assertEquals(0, $data['supervisors']);
    }

    public function test_stats_scoped_to_own_site_excludes_other_site_users(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $admin = $this->createUser(UserRoleEnum::ADMIN, $siteA);
        $this->createUser(UserRoleEnum::TECHNICIAN, $siteA);
        $this->createUser(UserRoleEnum::TECHNICIAN, $siteB); // must not appear

        Sanctum::actingAs($admin);

        $data = $this->getJson('/api/v1/users/stats')->assertOk()->json();
        $this->assertEquals(2, $data['total_users'], 'Only siteA users (admin + techA)');
        $this->assertEquals(1, $data['technicians']);
    }

    public function test_stats_with_role_filter_narrows_counts(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();

        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $this->createUser(UserRoleEnum::CLIENT_USER, $site);

        Sanctum::actingAs($admin);

        $data = $this->getJson('/api/v1/users/stats?role=technician')->assertOk()->json();
        $this->assertEquals(1, $data['total_users']);
        $this->assertEquals(1, $data['technicians']);
        $this->assertEquals(0, $data['clients']);
        $this->assertEquals(0, $data['supervisors']);
    }

    public function test_stats_super_admin_sees_all_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('Site A');
        $siteB = $this->createSite('Site B');

        $super = $this->createUser(UserRoleEnum::SUPER_ADMIN, $siteA);
        $this->createUser(UserRoleEnum::TECHNICIAN, $siteA);
        $this->createUser(UserRoleEnum::TECHNICIAN, $siteB);

        Sanctum::actingAs($super);

        $data = $this->getJson('/api/v1/users/stats')->assertOk()->json();
        $this->assertEquals(2, $data['technicians'], 'Super admin must count technicians from all sites');
    }

    public function test_stats_non_super_admin_requesting_super_admin_role_returns_zeros(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);

        Sanctum::actingAs($admin);

        $data = $this->getJson('/api/v1/users/stats?role=super_admin')->assertOk()->json();
        $this->assertEquals(0, $data['total_users']);
    }

    public function test_index_includes_work_order_performance_stats_per_user(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $tech = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        // P1-32 (D4): a company admin sees their own departments' work.
        $departmentId = $this->putInMaintenance($site, $admin);

        $base = [
            'site_id' => $site->id,
            'department_id' => $departmentId,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'test',
            'created_by' => $admin->id,
            'reported_by' => null,
            'assigned_to' => $tech->id,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ];

        // created_at is not fillable, so set it unguarded: response time counts from it.
        $t0 = now()->subDays(2);
        WorkOrder::unguarded(fn () => WorkOrder::query()->create(array_merge($base, [
            'status' => WorkOrderStatusEnum::CLOSED,
            'wo_number' => 'WO-'.Str::random(10),
            'created_at' => $t0,
            'responded_at' => $t0->copy()->addMinutes(30),
            'completed_at' => $t0->copy()->addHour(),
        ])));
        $t1 = now()->subDay();
        WorkOrder::unguarded(fn () => WorkOrder::query()->create(array_merge($base, [
            'status' => WorkOrderStatusEnum::CLOSED,
            'wo_number' => 'WO-'.Str::random(10),
            'created_at' => $t1,
            'responded_at' => $t1->copy()->addMinutes(60),
            'completed_at' => $t1->copy()->addHours(2),
        ])));
        WorkOrder::unguarded(fn () => WorkOrder::query()->create(array_merge($base, [
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'wo_number' => 'WO-'.Str::random(10),
            'created_at' => now(),
            'responded_at' => null,
            'completed_at' => null,
            'target_resolution_at' => now()->subHour(),
        ])));

        Sanctum::actingAs($admin);

        $row = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))
            ->firstWhere('id', $tech->id);

        $this->assertNotNull($row);
        $this->assertArrayHasKey('performance', $row);
        $this->assertSame(2, $row['performance']['completed_tickets']);
        $this->assertSame(1, $row['performance']['active_tickets']);
        $this->assertSame(1, $row['performance']['overdue_tickets']);
        $this->assertSame(45, $row['performance']['avg_response_time_minutes']);
        $this->assertSame('45m', $row['performance']['avg_response_time_display']);
    }

    public function test_index_includes_corrective_work_order_stats_per_technician(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $techA = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $techB = $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        // P1-32 (D4): a company admin sees their own departments' work.
        $departmentId = $this->putInMaintenance($site, $admin);

        $base = [
            'site_id' => $site->id,
            'department_id' => $departmentId,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'test',
            'created_by' => $admin->id,
            'reported_by' => null,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ];

        // techA: 2 closed + 1 active = 3 total → completion 67%
        WorkOrder::query()->create(array_merge($base, [
            'assigned_to' => $techA->id,
            'status' => WorkOrderStatusEnum::CLOSED,
            'wo_number' => 'WO-'.Str::random(10),
        ]));
        WorkOrder::query()->create(array_merge($base, [
            'assigned_to' => $techA->id,
            'status' => WorkOrderStatusEnum::CLOSED,
            'wo_number' => 'WO-'.Str::random(10),
        ]));
        WorkOrder::query()->create(array_merge($base, [
            'assigned_to' => $techA->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'wo_number' => 'WO-'.Str::random(10),
        ]));

        // techB: 1 active only → completion 0%
        WorkOrder::query()->create(array_merge($base, [
            'assigned_to' => $techB->id,
            'status' => WorkOrderStatusEnum::ASSIGNED,
            'wo_number' => 'WO-'.Str::random(10),
        ]));

        // PPM should not affect corrective stats
        WorkOrder::query()->create(array_merge($base, [
            'assigned_to' => $techA->id,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'wo_number' => 'WO-'.Str::random(10),
        ]));

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=technician&page=1&per_page=12');
        $response->assertOk();
        $this->assertSame(2, $response->json('meta.total'));

        $rows = collect($response->json('data'));
        $rowA = $rows->firstWhere('id', $techA->id);
        $rowB = $rows->firstWhere('id', $techB->id);

        $this->assertNotNull($rowA);
        $this->assertSame(1, $rowA['active_corrective_work_orders']);
        $this->assertSame(3, $rowA['total_corrective_work_orders']);
        $this->assertSame(2, $rowA['completed_corrective_work_orders']);
        $this->assertSame(67, $rowA['corrective_completion_rate']);

        $this->assertNotNull($rowB);
        $this->assertSame(1, $rowB['active_corrective_work_orders']);
        $this->assertSame(1, $rowB['total_corrective_work_orders']);
        $this->assertSame(0, $rowB['completed_corrective_work_orders']);
        $this->assertSame(0, $rowB['corrective_completion_rate']);
    }

    public function test_index_includes_meta_total_without_pagination(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN, $site);
        $this->createUser(UserRoleEnum::TECHNICIAN, $site);
        $this->createUser(UserRoleEnum::TECHNICIAN, $site);

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/users?role=technician');
        $response->assertOk();
        $this->assertSame(2, $response->json('meta.total'));
        $this->assertCount(2, $response->json('data'));
    }
}
