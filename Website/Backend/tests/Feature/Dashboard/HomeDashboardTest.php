<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_all_sites_and_can_filter_by_company(): void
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

        Asset::query()->create([
            'serial_number' => 'A-1',
            'name' => ['en' => 'Asset A', 'ar' => 'Asset A'],
            'site_id' => $siteA->id,
            'status' => 1,
        ]);
        Asset::query()->create([
            'serial_number' => 'B-1',
            'name' => ['en' => 'Asset B', 'ar' => 'Asset B'],
            'site_id' => $siteB->id,
            'status' => 1,
        ]);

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
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);

        $this->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.active_assets', 2);

        $this->getJson('/api/v1/reports/dashboard?company_id=' . $companyA->id)
            ->assertOk()
            ->assertJsonPath('kpis.active_assets', 1);
    }

    public function test_company_admin_scoped_to_company_sites(): void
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

        $admin = User::factory()->create(['current_site_id' => $siteA->id, 'status' => UserStatusEnum::ACTIVE]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        Sanctum::actingAs($admin);

        Asset::query()->create([
            'serial_number' => 'A-1',
            'name' => ['en' => 'Asset A', 'ar' => 'Asset A'],
            'site_id' => $siteA->id,
            'status' => 1,
        ]);
        Asset::query()->create([
            'serial_number' => 'B-1',
            'name' => ['en' => 'Asset B', 'ar' => 'Asset B'],
            'site_id' => $siteB->id,
            'status' => 1,
        ]);

        $this->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.active_assets', 1);
    }

    public function test_other_roles_locked_to_current_site_and_filter_is_forbidden(): void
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

        $supervisor = User::factory()->create(['current_site_id' => $siteA->id, 'status' => UserStatusEnum::ACTIVE]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        Sanctum::actingAs($supervisor);

        Asset::query()->create([
            'serial_number' => 'A-1',
            'name' => ['en' => 'Asset A', 'ar' => 'Asset A'],
            'site_id' => $siteA->id,
            'status' => 1,
        ]);
        Asset::query()->create([
            'serial_number' => 'B-1',
            'name' => ['en' => 'Asset B', 'ar' => 'Asset B'],
            'site_id' => $siteB->id,
            'status' => 1,
        ]);

        $this->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.active_assets', 1);

        $this->getJson('/api/v1/reports/dashboard?site_id=' . $siteB->id)
            ->assertForbidden();
    }

    public function test_site_manager_can_filter_between_enrolled_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $companyA = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);

        $siteA = Site::query()->create([
            'company_id' => $companyA->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $siteB = Site::query()->create([
            'company_id' => $companyA->id,
            'name' => ['en' => 'Site B', 'ar' => 'Site B'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $manager = User::factory()->create(['current_site_id' => $siteA->id, 'status' => UserStatusEnum::ACTIVE]);
        $manager->assignRole(UserRoleEnum::SITE_MANAGER);
        $manager->assignedSites()->syncWithoutDetaching([$siteA->id => ['is_primary' => true, 'joined_at' => now()]]);
        $manager->assignedSites()->syncWithoutDetaching([$siteB->id => ['is_primary' => false, 'joined_at' => now()]]);

        Sanctum::actingAs($manager);

        Asset::query()->create([
            'serial_number' => 'A-1',
            'name' => ['en' => 'Asset A', 'ar' => 'Asset A'],
            'site_id' => $siteA->id,
            'status' => 1,
        ]);
        Asset::query()->create([
            'serial_number' => 'B-1',
            'name' => ['en' => 'Asset B', 'ar' => 'Asset B'],
            'site_id' => $siteB->id,
            'status' => 1,
        ]);

        $this->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.active_assets', 1);

        $this->getJson('/api/v1/reports/dashboard?site_id=' . $siteB->id)
            ->assertOk()
            ->assertJsonPath('kpis.active_assets', 1)
            ->assertJsonPath('filters.applied.site_id', $siteB->id);
    }
}
