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

class MobileReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_index_returns_catalog_and_static_recent_reports(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
            'two_factor_verified_at' => now(),
        ]);
        $user->assignRole(UserRoleEnum::SUPERVISOR);
        $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/mobile/reports')
            ->assertOk()
            ->assertJsonStructure([
                'generate_report',
                'recent_reports',
                'filters',
                'monthly_operations',
                'asset_performance',
                'team_productivity',
                'cost_analysis',
            ]);
    }

    public function test_monthly_operations_default_range_works_and_is_scoped(): void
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

        Sanctum::actingAs($supervisor);

        // In-scope work order (siteA)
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
            'created_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
            'target_resolution_at' => now()->addHour(),
        ]);

        // Out-of-scope (siteB)
        WorkOrder::query()->create([
            'site_id' => $siteB->id,
            'department_id' => $department->id,
            'building_id' => null,
            'floor_id' => null,
            'service_type' => 1,
            'priority' => 1,
            'description' => 'B1',
            'status' => WorkOrderStatusEnum::CLOSED,
            'created_by' => $supervisor->id,
            'reported_by' => null,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::random(10),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'created_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
            'target_resolution_at' => now()->addHour(),
        ]);

        $this->getJson('/api/v1/mobile/reports')
            ->assertOk()
            ->assertJsonPath('monthly_operations.operations_overview.total_orders', 1);
    }

    public function test_date_validation_requires_both_dates(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
            'two_factor_verified_at' => now(),
        ]);
        $user->assignRole(UserRoleEnum::SUPERVISOR);
        $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/mobile/reports?start_date=2026-01-10')
            ->assertStatus(422);
    }
}
