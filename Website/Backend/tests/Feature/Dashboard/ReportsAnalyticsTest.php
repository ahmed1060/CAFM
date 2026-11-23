<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportsAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_filter_by_company_and_gets_kpis(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $companyA = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $companyB = Company::query()->create(['name' => 'B', 'type' => CompanyTypeEnum::CORPORATION]);

        $siteA = Site::query()->create([
            'company_id' => $companyA->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $siteB = Site::query()->create([
            'company_id' => $companyB->id,
            'name' => ['en' => 'Site B', 'ar' => 'Site B'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $super = User::factory()->create(['current_site_id' => $siteA->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        WorkOrder::query()->create([
            'site_id' => $siteA->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'x',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'created_at' => now()->subDays(5),
        ]);

        WorkOrder::query()->create([
            'site_id' => $siteB->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'y',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'created_at' => now()->subDays(5),
        ]);

        $this->getJson('/api/v1/reports/analytics')
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 2);

        $this->getJson('/api/v1/reports/analytics?company_id=' . $companyA->id)
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 1)
            ->assertJsonPath('filters.applied.company_id', $companyA->id);
    }

    public function test_company_admin_cannot_filter_company_id_but_can_filter_site_id(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $companyA = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $companyB = Company::query()->create(['name' => 'B', 'type' => CompanyTypeEnum::CORPORATION]);

        $siteA1 = Site::query()->create([
            'company_id' => $companyA->id,
            'name' => ['en' => 'Site A1', 'ar' => 'Site A1'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $siteA2 = Site::query()->create([
            'company_id' => $companyA->id,
            'name' => ['en' => 'Site A2', 'ar' => 'Site A2'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $siteB = Site::query()->create([
            'company_id' => $companyB->id,
            'name' => ['en' => 'Site B', 'ar' => 'Site B'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $admin = User::factory()->create(['current_site_id' => $siteA1->id, 'status' => UserStatusEnum::ACTIVE]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        Sanctum::actingAs($admin);

        WorkOrder::query()->create([
            'site_id' => $siteA1->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'x',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $admin->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
        WorkOrder::query()->create([
            'site_id' => $siteA2->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'y',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $admin->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ]);
        WorkOrder::query()->create([
            'site_id' => $siteB->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'z',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $admin->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ]);

        $this->getJson('/api/v1/reports/analytics?company_id=' . $companyA->id)->assertForbidden();

        $this->getJson('/api/v1/reports/analytics?site_id=' . $siteA1->id)
            ->assertOk()
            ->assertJsonPath('filters.applied.site_id', $siteA1->id);
    }

    public function test_supervisor_filters_forbidden_and_dates_are_validated(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $supervisor = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        Sanctum::actingAs($supervisor);

        $this->getJson('/api/v1/reports/analytics?site_id=' . $site->id)->assertForbidden();

        $this->getJson('/api/v1/reports/analytics?start_date=2026-01-10')->assertStatus(422);

        $this->getJson('/api/v1/reports/analytics?start_date=2026-02-10&end_date=2026-01-10')->assertStatus(422);
    }

    public function test_monthly_trends_bucket_shape(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $super = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        $createdAt = Carbon::parse('2026-01-15 10:00:00');
        WorkOrder::query()->create([
            'site_id' => $site->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'x',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'created_at' => $createdAt,
            'completed_at' => Carbon::parse('2026-01-16 10:00:00'),
        ]);

        $this->getJson('/api/v1/reports/analytics?start_date=2026-01-01&end_date=2026-02-28')
            ->assertOk()
            ->assertJsonPath('monthly_performance_trends.0.month', '2026-01')
            ->assertJsonStructure([
                'monthly_performance_trends' => [
                    ['month', 'ppm_count', 'cm_count', 'completed_count'],
                ],
                'site_comparison',
                'priority_distribution',
                'resolution_time_distribution',
                'service_type_performance',
                'top_technician_performance',
                'filters' => [
                    'available_departments',
                    'applied' => [
                        'department_id',
                        'department_ids',
                    ],
                ],
            ]);
    }

    public function test_can_filter_analytics_by_department(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $deptA = Department::query()->create([
            'name' => ['en' => 'Plumbing', 'ar' => 'سباكة'],
            'active' => true,
        ]);
        $deptB = Department::query()->create([
            'name' => ['en' => 'Electrical', 'ar' => 'كهرباء'],
            'active' => true,
        ]);

        $super = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        WorkOrder::query()->create([
            'site_id' => $site->id,
            'department_id' => $deptA->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'plumbing wo',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'created_at' => now()->subDays(3),
        ]);
        WorkOrder::query()->create([
            'site_id' => $site->id,
            'department_id' => $deptB->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'electrical wo',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'created_at' => now()->subDays(3),
        ]);

        $this->getJson('/api/v1/reports/analytics')
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 2)
            ->assertJsonPath('filters.available_departments.0.id', $deptA->id);

        $this->getJson('/api/v1/reports/analytics?department_id=' . $deptA->id)
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 1)
            ->assertJsonPath('filters.applied.department_id', $deptA->id)
            ->assertJsonPath('filters.applied.department_ids.0', $deptA->id);

        $this->getJson('/api/v1/reports/analytics?department_ids[]=' . $deptA->id . '&department_ids[]=' . $deptB->id)
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 2)
            ->assertJsonPath('filters.applied.department_id', null);

        $this->getJson('/api/v1/reports/analytics?department_id=999999')
            ->assertStatus(422);
    }

    public function test_can_filter_analytics_by_work_order_type(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $super = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        WorkOrder::query()->create([
            'site_id' => $site->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'ppm wo',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'created_at' => now()->subDays(3),
        ]);
        WorkOrder::query()->create([
            'site_id' => $site->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'cm wo',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $super->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'created_at' => now()->subDays(3),
        ]);

        $this->getJson('/api/v1/reports/analytics')
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 2)
            ->assertJsonPath('filters.applied.work_order_types', [])
            ->assertJsonPath('filters.available_work_order_types.0.key', 'ppm');

        $this->getJson('/api/v1/reports/analytics?work_order_type=ppm')
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 1)
            ->assertJsonPath('filters.applied.work_order_type', WorkOrderTypeEnum::PPM);

        $this->getJson('/api/v1/reports/analytics?work_order_type=corrective')
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 1)
            ->assertJsonPath('filters.applied.work_order_type', WorkOrderTypeEnum::CORRECTIVE);

        $this->getJson('/api/v1/reports/analytics?work_order_type=both')
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 2)
            ->assertJsonPath('filters.applied.work_order_type', null);

        $this->getJson('/api/v1/reports/analytics?work_order_type=' . WorkOrderTypeEnum::PPM)
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 1);

        $this->getJson('/api/v1/reports/analytics?work_order_type=invalid')
            ->assertStatus(422);
    }
}
