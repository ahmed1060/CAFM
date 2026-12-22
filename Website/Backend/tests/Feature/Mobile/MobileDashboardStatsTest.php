<?php

namespace Tests\Feature\Mobile;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileDashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_aggregates_across_assigned_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $siteA = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $siteB = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site B', 'ar' => 'Site B'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $supervisor = User::factory()->create([
            'current_site_id' => $siteA->id,
            'status' => UserStatusEnum::ACTIVE,
            'two_factor_verified_at' => now(),
        ]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        // P1-32: a supervisor sees only their own departments' orders.
        $department = Department::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Maintenance', 'ar' => 'صيانة'],
            'active' => true,
        ]);
        $supervisor->update(['department_id' => $department->id]);
        $supervisor->assignedSites()->syncWithoutDetaching([$siteA->id => ['is_primary' => true, 'joined_at' => now()]]);
        $supervisor->assignedSites()->syncWithoutDetaching([$siteB->id => ['is_primary' => false, 'joined_at' => now()]]);

        Sanctum::actingAs($supervisor);

        // Site A: 2 WOs (1 closed, 1 in progress)
        WorkOrder::query()->create([
            'site_id' => $siteA->id,
            'department_id' => $department->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => 1,
            'description' => 'A1',
            'status' => WorkOrderStatusEnum::CLOSED,
            'created_by' => $supervisor->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'completed_at' => now()->subDay(),
            'target_resolution_at' => now()->subHours(2),
        ]);
        WorkOrder::query()->create([
            'site_id' => $siteA->id,
            'department_id' => $department->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => 1,
            'description' => 'A2',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $supervisor->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ]);

        // Site B: 1 pending review (completed_at set, SLA compliant)
        WorkOrder::query()->create([
            'site_id' => $siteB->id,
            'department_id' => $department->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => 1,
            'description' => 'B1',
            'status' => WorkOrderStatusEnum::PENDING_REVIEW,
            'created_by' => $supervisor->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'completed_at' => now()->subHours(1),
            'target_resolution_at' => now()->addHours(2),
        ]);

        $this->getJson('/api/v1/mobile/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('operations_overview.total_orders', 3)
            ->assertJsonPath('operations_overview.completed', 1)
            ->assertJsonPath('operations_overview.in_progress', 1)
            ->assertJsonPath('operations_overview.pending_review', 1)
            ->assertJsonStructure([
                'operations_overview' => ['total_orders', 'completed', 'in_progress', 'pending_review'],
                'monthly_trends',
                'site_performance',
            ]);
    }
}
