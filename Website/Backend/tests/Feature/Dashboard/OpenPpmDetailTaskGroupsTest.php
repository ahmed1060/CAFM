<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Models\Company;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

class OpenPpmDetailTaskGroupsTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    public function test_open_ppm_show_returns_task_groups_like_checklist_view(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Open PPM Groups Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site', 'ar' => 'موقع'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $this->putInMaintenance($site, $admin);
        $admin->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);
        Sanctum::actingAs($admin);

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-' . Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
        ]);

        $checklist = Checklist::query()->create([
            'name' => ['en' => 'Checklist', 'ar' => 'قائمة'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $plan->checklists()->attach($checklist->id);

        $group = ChecklistTaskGroup::query()->create([
            'name' => ['en' => 'Safety', 'ar' => 'سلامة'],
            'order' => 1,
        ]);

        $groupedTask = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'task_group_id' => $group->id,
            'name' => ['en' => 'Check valves', 'ar' => 'فحص'],
            'required' => true,
            'order' => 1,
        ]);
        $ungroupedTask = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'task_group_id' => null,
            'name' => ['en' => 'General note', 'ar' => 'ملاحظة'],
            'required' => false,
            'order' => 2,
        ]);

        $wo = WorkOrder::query()->create([
            'site_id' => $site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $admin->id,
            'wo_number' => 'WO-' . Str::random(8),
        ]);

        $wo->maintenanceTasks()->attach([
            $groupedTask->id => [
                'completed' => false,
                'completed_at' => null,
                'completed_by' => null,
                'notes' => null,
            ],
            $ungroupedTask->id => [
                'completed' => true,
                'completed_at' => now(),
                'completed_by' => $admin->id,
                'notes' => 'done',
            ],
        ]);

        $response = $this->getJson('/api/v1/open-ppms/' . $wo->id);
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'task_groups',
                    'ungrouped_tasks',
                    'maintenance_tasks',
                    'tasks',
                ],
            ]);

        $this->assertCount(1, $response->json('data.task_groups'));
        $this->assertSame($group->id, $response->json('data.task_groups.0.id'));
        $this->assertSame($groupedTask->id, $response->json('data.task_groups.0.maintenance_tasks.0.id'));
        // Numbers, as the published mobile apps read them.
        $this->assertSame(0, $response->json('data.task_groups.0.maintenance_tasks.0.completed'));
        $this->assertSame(1, collect($response->json('data.tasks'))->firstWhere('id', $ungroupedTask->id)['completed']);
        $this->assertSame(WorkOrderTypeEnum::PPM, $response->json('data.work_order_type'));

        $ungroupedIds = collect($response->json('data.ungrouped_tasks'))->pluck('id')->all();
        $this->assertContains($ungroupedTask->id, $ungroupedIds);
        $this->assertNotContains($groupedTask->id, $ungroupedIds);
        $this->assertTrue((bool) collect($response->json('data.ungrouped_tasks'))
            ->firstWhere('id', $ungroupedTask->id)['completed']);

        $flatIds = collect($response->json('data.maintenance_tasks'))->pluck('id')->all();
        $this->assertContains($groupedTask->id, $flatIds);
        $this->assertContains($ungroupedTask->id, $flatIds);
    }
}
