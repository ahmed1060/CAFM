<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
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
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CorrectiveWorkOrderDepartmentScopeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{site: Site, maintenanceDept: Department, cleaningDept: Department}
     */
    private function createFixture(): array
    {
        $company = Company::query()->create([
            'name' => 'Hemaiah',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $maintenanceDept = Department::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Maintenance', 'ar' => 'صيانة'],
            'active' => true,
        ]);

        $cleaningDept = Department::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Cleaning', 'ar' => 'نظافة'],
            'active' => true,
        ]);

        return compact('site', 'maintenanceDept', 'cleaningDept');
    }

    private function createSupervisor(Site $site, Department $department): User
    {
        $supervisor = User::factory()->create([
            'current_site_id' => $site->id,
            'department_id' => $department->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $supervisor->assignRole(UserRoleEnum::SUPERVISOR);
        $supervisor->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $supervisor;
    }

    private function createCorrective(Site $site, User $creator, ?Department $department, string $description): WorkOrder
    {
        return WorkOrder::query()->create([
            'site_id' => $site->id,
            'department_id' => $department?->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => $description,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $creator->id,
            'reported_by' => $creator->id,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
    }

    public function test_store_accepts_department_id(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();

        $admin = User::factory()->create([
            'current_site_id' => $fixture['site']->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->assignedSites()->syncWithoutDetaching([
            $fixture['site']->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/corrective-work-orders', [
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => MaintenanceCategoryEnum::CIVIL,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak in bathroom',
            'department_id' => $fixture['maintenanceDept']->id,
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.department_id', $fixture['maintenanceDept']->id);

        $this->assertDatabaseHas('work_orders', [
            'description' => 'Leak in bathroom',
            'department_id' => $fixture['maintenanceDept']->id,
        ]);
    }

    public function test_supervisor_index_only_sees_own_department(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();
        $supervisor = $this->createSupervisor($fixture['site'], $fixture['maintenanceDept']);

        $creator = User::factory()->create([
            'current_site_id' => $fixture['site']->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $creator->assignRole(UserRoleEnum::ADMIN);
        $creator->assignedSites()->syncWithoutDetaching([
            $fixture['site']->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $mine = $this->createCorrective($fixture['site'], $creator, $fixture['maintenanceDept'], 'Maintenance issue');
        $other = $this->createCorrective($fixture['site'], $creator, $fixture['cleaningDept'], 'Cleaning issue');

        Sanctum::actingAs($supervisor);

        $response = $this->getJson('/api/v1/corrective-work-orders');
        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($mine->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_admin_index_only_sees_own_department(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();

        $admin = User::factory()->create([
            'current_site_id' => $fixture['site']->id,
            'department_id' => $fixture['maintenanceDept']->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->assignedSites()->syncWithoutDetaching([
            $fixture['site']->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $mine = $this->createCorrective($fixture['site'], $admin, $fixture['maintenanceDept'], 'Maintenance issue');
        $other = $this->createCorrective($fixture['site'], $admin, $fixture['cleaningDept'], 'Cleaning issue');

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/corrective-work-orders');
        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($mine->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_admin_and_supervisor_technicians_only_same_department_active(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();
        $site = $fixture['site'];

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'department_id' => $fixture['maintenanceDept']->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $supervisor = $this->createSupervisor($site, $fixture['maintenanceDept']);

        $sameDeptActive = User::factory()->create([
            'current_site_id' => $site->id,
            'department_id' => $fixture['maintenanceDept']->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $sameDeptActive->assignRole(UserRoleEnum::TECHNICIAN);
        $sameDeptActive->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $sameDeptInactive = User::factory()->create([
            'current_site_id' => $site->id,
            'department_id' => $fixture['maintenanceDept']->id,
            'status' => UserStatusEnum::INACTIVE,
        ]);
        $sameDeptInactive->assignRole(UserRoleEnum::TECHNICIAN);
        $sameDeptInactive->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $otherDeptActive = User::factory()->create([
            'current_site_id' => $site->id,
            'department_id' => $fixture['cleaningDept']->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $otherDeptActive->assignRole(UserRoleEnum::TECHNICIAN);
        $otherDeptActive->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        foreach ([$admin, $supervisor] as $actor) {
            Sanctum::actingAs($actor);

            $response = $this->getJson('/api/v1/corrective-work-orders/technicians');
            $response->assertOk();
            $response->assertJsonPath('meta.current_page', 1);
            $response->assertJsonPath('meta.per_page', 10);

            $ids = collect($response->json('technicians') ?? $response->json('data.technicians'))->pluck('id')->all();
            $this->assertContains($sameDeptActive->id, $ids);
            $this->assertNotContains($sameDeptInactive->id, $ids);
            $this->assertNotContains($otherDeptActive->id, $ids);
        }

        $workOrder = $this->createCorrective($site, $admin, $fixture['maintenanceDept'], 'Assign me');

        Sanctum::actingAs($admin);
        $assignResponse = $this->getJson('/api/v1/corrective-work-orders/' . $workOrder->id . '/technicians');
        $assignResponse->assertOk();
        $assignResponse->assertJsonPath('meta.current_page', 1);
        $assignResponse->assertJsonPath('meta.per_page', 10);
        $assignIds = collect($assignResponse->json('technicians') ?? $assignResponse->json('data.technicians'))->pluck('id')->all();
        $this->assertContains($sameDeptActive->id, $assignIds);
        $this->assertNotContains($sameDeptInactive->id, $assignIds);
        $this->assertNotContains($otherDeptActive->id, $assignIds);
        $this->assertSame(count($assignIds), $assignResponse->json('meta.total'));
    }
}
