<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\Incident;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkPermit;
use App\Models\Zone;
use App\Services\SiteService;
use App\Services\UserService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

class SiteScopingTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    public function test_company_admin_without_sites_sees_empty_site_scoped_lists(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = $this->createUser(UserRoleEnum::ADMIN);
        $site = $this->createSite();
        $name = ['en' => 'Test record', 'ar' => 'Test record'];
        $attributes = ['site_id' => $site->id, 'name' => $name];
        $building = Building::query()->create($attributes);
        $plan = $this->createPlan($site, 'TEST-PLAN');
        $department = Department::query()->create(['name' => $name]);
        $admin->assignedDepartments()->attach($department);

        Asset::query()->create($attributes + [
            'serial_number' => 'TEST-ASSET',
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);
        Checklist::query()->create($attributes + ['frequency' => FrequencyEnum::MONTHLY]);
        Incident::query()->create([
            'site_id' => $site->id,
            'incident_number' => 'TEST-INCIDENT',
            'title' => 'Test incident',
            'type' => 'Test type',
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'severity' => IncidentSeverityEnum::MINOR,
            'status' => IncidentStatusEnum::REPORTED,
        ]);
        SiteServiceSla::query()->create(['site_id' => $site->id, 'service_type' => ServiceTypeEnum::MAINTENANCE]);
        Unit::query()->create($attributes + ['building_id' => $building->id]);
        Zone::query()->create($attributes + ['building_id' => $building->id]);
        WorkPermit::query()->create([
            'site_id' => $site->id,
            'checklist_number' => 'TEST-PERMIT',
            'name' => 'Test permit',
            'category' => SafetyCategoryEnum::PRE_WORK,
        ]);

        $orderAttributes = [
            'site_id' => $site->id,
            'department_id' => $department->id,
            'assigned_to' => $admin->id,
            'created_by' => $admin->id,
            'description' => 'Test work order',
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
        ];
        WorkOrder::query()->create($orderAttributes + ['work_order_type' => WorkOrderTypeEnum::CORRECTIVE, 'wo_number' => 'TEST-CORRECTIVE']);
        WorkOrder::query()->create($orderAttributes + ['work_order_type' => WorkOrderTypeEnum::PPM, 'ppm_plan_id' => $plan->id, 'wo_number' => 'TEST-PPM']);

        Sanctum::actingAs($admin);

        $counts = [];
        foreach ([
            'assets', 'buildings', 'checklists', 'incidents', 'open-ppms', 'ppm-plans',
            'site-service-slas', 'units', 'corrective-work-orders', 'work-orders/my-assigned',
            'work-permits', 'zones',
        ] as $endpoint) {
            $data = $this->getJson('/api/v1/'.$endpoint)->assertOk()->json('data');
            $this->assertIsArray($data, $endpoint);
            $counts[$endpoint] = count($data);
        }

        $this->assertSame(array_fill_keys(array_keys($counts), 0), $counts);
    }

    public function test_ppm_technician_options_follow_the_plans_site(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN);
        $admin->update(['current_site_id' => $site->id]);
        $this->putInMaintenance($site, $admin);
        $local = $this->createPlan($site, 'TEST-PLAN-LOCAL');
        $external = $this->createPlan($otherSite, 'TEST-PLAN-EXTERNAL');

        Sanctum::actingAs($admin);
        $this->getJson("/api/v1/ppm-plans/{$local->id}/technicians")->assertOk();
        $this->getJson("/api/v1/ppm-plans/{$external->id}/technicians")->assertForbidden();
    }

    public function test_ppm_statistics_follow_the_same_site_scope_as_the_list(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $first = $this->createSite();
        $second = $this->createSite($first->company);
        $other = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::ADMIN);
        $this->putInMaintenance($first, $admin);
        $this->createPlan($first, 'TEST-PLAN-1');
        $this->createPlan($second, 'TEST-PLAN-2');
        $this->createPlan($other, 'TEST-PLAN-3');

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/ppm-plans/stats')->assertOk()->assertExactJson([
            'total' => 0,
            'active' => 0,
            'overdue' => 0,
            'due_this_week' => 0,
        ]);

        $admin->assignedSites()->attach([$first->id, $second->id]);
        $this->getJson('/api/v1/ppm-plans')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/ppm-plans/stats')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/v1/ppm-plans/stats?site_id='.$first->id)->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/v1/ppm-plans/stats?site_id='.$other->id)->assertForbidden();

        Sanctum::actingAs($this->createUser(UserRoleEnum::SUPER_ADMIN));
        $this->getJson('/api/v1/ppm-plans/stats')->assertOk()->assertJsonPath('total', 3);
    }

    public function test_new_sites_enroll_only_their_company_admins(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $company = $this->createCompany();
        $admin = app(UserService::class)->createUser([
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'email' => 'first-site-admin@example.test',
            'password' => 'test-admin-password',
            'status' => UserStatusEnum::ACTIVE,
            'company_id' => $company->id,
        ], UserRoleEnum::ADMIN);
        $otherAdmin = $this->createUser(UserRoleEnum::ADMIN);
        $otherAdmin->assignedSites()->attach($this->createSite());
        $superAdmin = $this->createUser(UserRoleEnum::SUPER_ADMIN);

        Sanctum::actingAs($superAdmin);
        $firstSiteId = $this->postJson('/api/v1/sites', [
            'company_id' => $company->id,
            'name' => ['en' => 'First site', 'ar' => 'First site'],
        ])->assertCreated()->json('data.id');

        $legacyAdmin = $this->createUser(UserRoleEnum::ADMIN);
        $legacyAdmin->assignedSites()->attach($firstSiteId);
        $supervisor = $this->createUser(UserRoleEnum::SUPERVISOR);
        $supervisor->assignedSites()->attach($firstSiteId);

        $secondSiteId = $this->postJson('/api/v1/sites', [
            'company_id' => $company->id,
            'name' => ['en' => 'Second site', 'ar' => 'Second site'],
        ])->assertCreated()->json('data.id');

        $this->assertSame([$firstSiteId, $secondSiteId], $admin->fresh()->getAssignedSiteIdsForListing());
        $this->assertTrue($legacyAdmin->hasAccessToSite($secondSiteId));
        $this->assertFalse($otherAdmin->hasAccessToSite($secondSiteId));
        $this->assertFalse($supervisor->hasAccessToSite($secondSiteId));

        Sanctum::actingAs($admin->fresh());
        $this->getJson('/api/v1/sites')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_transferring_an_admin_to_a_company_without_sites_clears_old_access(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $oldSite = $this->createSite();
        $newCompany = $this->createCompany();
        $admin = $this->createUser(UserRoleEnum::ADMIN);
        $admin->update(['current_site_id' => $oldSite->id]);

        $admin = app(UserService::class)->updateUser($admin, ['company_id' => $newCompany->id]);

        $this->assertNull($admin->current_site_id);
        $this->assertSame([], $admin->getAssignedSiteIdsForListing());

        $newSite = app(SiteService::class)->create([
            'company_id' => $newCompany->id,
            'name' => ['en' => 'First site', 'ar' => 'First site'],
        ]);
        $this->assertSame([$newSite->id], $admin->getAssignedSiteIdsForListing());
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createCompany(): Company
    {
        return Company::query()->create(['name' => 'Test company', 'type' => CompanyTypeEnum::CORPORATION]);
    }

    private function createSite(?Company $company = null): Site
    {
        return Site::query()->create([
            'company_id' => ($company ?? $this->createCompany())->id,
            'name' => ['en' => 'Test site', 'ar' => 'Test site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function createPlan(Site $site, string $number): PpmPlan
    {
        return PpmPlan::query()->create([
            'site_id' => $site->id,
            'plan_number' => $number,
            'name' => ['en' => 'Test plan', 'ar' => 'Test plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
        ]);
    }
}
