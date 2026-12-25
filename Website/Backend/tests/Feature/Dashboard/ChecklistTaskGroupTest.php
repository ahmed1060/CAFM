<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Models\Company;
use App\Models\MaintenanceTask;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChecklistTaskGroupTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(?Site $site = null): User
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = User::factory()->create([
            'status' => UserStatusEnum::ACTIVE,
            'company_id' => $site?->company_id,
            'current_site_id' => $site?->id,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function createChecklist(?Site $site = null): Checklist
    {
        return Checklist::query()->create([
            'name' => ['en' => 'HVAC Checklist', 'ar' => 'قائمة HVAC'],
            'frequency' => FrequencyEnum::MONTHLY,
            'site_id' => $site?->id,
        ]);
    }

    private function createSite(): Site
    {
        $company = Company::query()->create([
            'name' => 'Test Company',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Test Site', 'ar' => 'Test Site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    public function test_only_super_admins_can_open_and_add_tasks_to_a_checklist_with_no_site(): void
    {
        $actor = $this->actingAdmin($this->createSite());
        $checklist = $this->createChecklist();
        $url = '/api/v1/checklists/'.$checklist->id;
        $task = [
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Test task', 'ar' => 'Test task'],
        ];

        $this->getJson($url)->assertForbidden();
        $this->postJson('/api/v1/maintenance-tasks', $task)->assertForbidden();

        $actor->assignRole(UserRoleEnum::SUPER_ADMIN);
        $this->getJson($url)->assertOk();
        $this->postJson('/api/v1/maintenance-tasks', $task)->assertCreated();
    }

    public function test_crud_checklist_task_groups_without_checklist_id(): void
    {
        $actor = $this->actingAdmin();
        $this->postJson('/api/v1/checklist-task-groups')->assertForbidden();
        $actor->assignRole(UserRoleEnum::SUPER_ADMIN);

        $create = $this->postJson('/api/v1/checklist-task-groups', [
            'name' => ['en' => 'Safety', 'ar' => 'سلامة'],
            'order' => 1,
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.name.en', 'Safety');

        $this->assertDatabaseHas('checklist_task_groups', [
            'id' => $create->json('data.id'),
            'checklist_id' => null,
        ]);

        $groupId = $create->json('data.id');

        $this->getJson('/api/v1/checklist-task-groups')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $groupId);

        $this->putJson('/api/v1/checklist-task-groups/' . $groupId, [
            'name' => ['en' => 'Safety Checks', 'ar' => 'فحوصات السلامة'],
        ])
            ->assertOk()
            ->assertJsonPath('data.name.en', 'Safety Checks');

        $this->deleteJson('/api/v1/checklist-task-groups/' . $groupId)
            ->assertOk();

        $this->assertSoftDeleted('checklist_task_groups', ['id' => $groupId]);
    }

    public function test_a_group_that_a_checklist_uses_cannot_be_deleted(): void
    {
        $this->actingAdmin()->assignRole(UserRoleEnum::SUPER_ADMIN);
        $checklist = $this->createChecklist($this->createSite());
        $group = ChecklistTaskGroup::query()->create(['name' => ['en' => 'Safety', 'ar' => 'سلامة'], 'order' => 1]);
        $task = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'task_group_id' => $group->id,
            'name' => ['en' => 'Check valves', 'ar' => 'فحص الصمامات'],
            'required' => true,
            'order' => 1,
        ]);

        $this->deleteJson('/api/v1/checklist-task-groups/' . $group->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('task_group');
        $this->assertNotSoftDeleted('checklist_task_groups', ['id' => $group->id]);

        // A task that is gone, or whose checklist is gone, no longer holds the group.
        $checklist->delete();
        $this->assertSame($group->id, MaintenanceTask::withTrashed()->find($task->id)->task_group_id);
        $this->deleteJson('/api/v1/checklist-task-groups/' . $group->id)->assertOk();
        $this->assertSoftDeleted('checklist_task_groups', ['id' => $group->id]);
    }

    public function test_checklist_show_returns_tasks_grouped(): void
    {
        $site = $this->createSite();
        $this->actingAdmin($site);
        $checklist = $this->createChecklist($site);

        $group = ChecklistTaskGroup::query()->create([
            'name' => ['en' => 'Safety', 'ar' => 'سلامة'],
            'order' => 1,
        ]);

        $groupedTask = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'task_group_id' => $group->id,
            'name' => ['en' => 'Check valves', 'ar' => 'فحص الصمامات'],
            'required' => true,
            'order' => 1,
        ]);

        $ungroupedTask = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'task_group_id' => null,
            'name' => ['en' => 'General note', 'ar' => 'ملاحظة عامة'],
            'required' => false,
            'order' => 2,
        ]);

        $response = $this->getJson('/api/v1/checklists/' . $checklist->id);
        $response->assertOk();

        $this->assertCount(1, $response->json('data.task_groups'));
        $this->assertSame($group->id, $response->json('data.task_groups.0.id'));
        $this->assertSame($groupedTask->id, $response->json('data.task_groups.0.maintenance_tasks.0.id'));

        $ungroupedIds = collect($response->json('data.ungrouped_tasks'))->pluck('id')->all();
        $this->assertContains($ungroupedTask->id, $ungroupedIds);
        $this->assertNotContains($groupedTask->id, $ungroupedIds);

        $flatIds = collect($response->json('data.maintenance_tasks'))->pluck('id')->all();
        $this->assertContains($groupedTask->id, $flatIds);
        $this->assertContains($ungroupedTask->id, $flatIds);
    }

    public function test_maintenance_task_accepts_task_group_id(): void
    {
        $site = $this->createSite();
        $this->actingAdmin($site)->givePermissionTo(PermissionEnum::PPM_CREATE_PLAN);
        $checklist = $this->createChecklist($site);

        $group = ChecklistTaskGroup::query()->create([
            'name' => ['en' => 'Electrical', 'ar' => 'كهرباء'],
            'order' => 1,
        ]);

        $response = $this->postJson('/api/v1/maintenance-tasks', [
            'checklist_id' => $checklist->id,
            'task_group_id' => $group->id,
            'name' => ['en' => 'Inspect panel', 'ar' => 'فحص اللوحة'],
            'required' => true,
            'order' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.task_group_id', $group->id)
            ->assertJsonPath('data.task_group.id', $group->id);
    }
}
