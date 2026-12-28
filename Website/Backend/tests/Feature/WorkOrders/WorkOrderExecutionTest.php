<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PermissionEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusHistory;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * P1-18 (D6, D6a, D6b, D6c; CLS-01, FRM-01): who executes work orders.
 */
class WorkOrderExecutionTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Department $department;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['system_logs.sync' => true]);
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->department = Department::query()->create([
            'name' => ['en' => 'Maintenance', 'ar' => 'صيانة'],
            'active' => true,
        ]);
        $this->admin = $this->makeUser(UserRoleEnum::ADMIN);
    }

    public function test_technician_executes_their_own_corrective(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $wo = $this->corrective($tech, WorkOrderStatusEnum::ASSIGNED);

        Sanctum::actingAs($tech);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertOk();
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'Waiting for part', 'remarks' => 'Ordered'])->assertOk();
        // CC-24: on hold, only someone with work_orders.resume goes on.
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$wo->id}/set-on-progress")->assertForbidden();
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertForbidden();
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/complete", [])->assertForbidden();
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->fresh()->status);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR));
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertOk();
        Sanctum::actingAs($tech);
        // Reaches the completion rules (photo required), not the permission layer.
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/complete", [])->assertStatus(422);
    }

    public function test_only_someone_who_assigns_sends_finished_work_back(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $wo = $this->corrective($tech, WorkOrderStatusEnum::PENDING_REVIEW);
        $url = "/api/v1/corrective-work-orders/{$wo->id}/reassign-same";

        foreach ([$tech, $this->makeUser(UserRoleEnum::TECHNICIAN)] as $technician) {
            Sanctum::actingAs($technician);
            $this->postJson($url, ['remarks' => 'Not finished'])->assertForbidden();
        }
        $this->assertSame(WorkOrderStatusEnum::PENDING_REVIEW, (int) $wo->fresh()->status);

        foreach ([UserRoleEnum::SUPERVISOR, UserRoleEnum::ADMIN] as $role) {
            $wo->fresh()->update(['status' => WorkOrderStatusEnum::PENDING_REVIEW]);
            Sanctum::actingAs($this->makeUser($role));
            $this->postJson($url, [])->assertStatus(422);
            $this->postJson($url, ['remarks' => 'Not finished'])->assertOk();
            $this->assertSame(WorkOrderStatusEnum::REASSIGNED, (int) $wo->fresh()->status);
            $this->assertSame($tech->id, (int) $wo->fresh()->assigned_to);
        }
    }

    public function test_technician_executes_their_own_ppm(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        [$wo, $task] = $this->ppm($tech);

        Sanctum::actingAs($tech);

        $this->getJson("/api/v1/work-orders/{$wo->id}/tasks")->assertOk();
        $this->putJson("/api/v1/work-orders/{$wo->id}/tasks/{$task->id}")->assertOk();
        $this->postJson("/api/v1/work-orders/{$wo->id}/spare-parts", ['part_name' => 'Filter', 'quantity' => 1])->assertSuccessful();
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", ['reason' => 'No access', 'remarks' => 'Locked room'])->assertOk();
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertForbidden();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR));
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
        Sanctum::actingAs($tech);
        // Reaches the completion rules (photo required), not the permission layer.
        $this->postJson("/api/v1/open-ppms/{$wo->id}/complete", [])->assertStatus(422);
    }

    public function test_technician_gets_403_on_someone_elses_work(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $corrective = $this->corrective($other, WorkOrderStatusEnum::ASSIGNED);
        [$ppm, $task] = $this->ppm($other);
        $unassigned = $this->corrective(null, WorkOrderStatusEnum::SUBMITTED);

        Sanctum::actingAs($tech);

        $this->postJson("/api/v1/corrective-work-orders/{$corrective->id}/start")->assertForbidden();
        $this->postJson("/api/v1/corrective-work-orders/{$unassigned->id}/start")->assertForbidden();
        $this->putJson("/api/v1/work-orders/{$ppm->id}/tasks/{$task->id}")->assertForbidden();
        $this->postJson("/api/v1/open-ppms/{$ppm->id}/set-on-hold", ['reason' => 'x', 'remarks' => 'y'])->assertForbidden();
        $this->postJson("/api/v1/work-orders/{$ppm->id}/spare-parts", ['part_name' => 'Filter', 'quantity' => 1])->assertForbidden();

        $this->assertSame(WorkOrderStatusEnum::ASSIGNED, (int) $corrective->fresh()->status);
    }

    public function test_supervisor_acts_on_behalf_without_a_reason_and_is_logged(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $wo = $this->corrective($tech, WorkOrderStatusEnum::ASSIGNED);
        [$ppm, $task] = $this->ppm($tech);

        Sanctum::actingAs($supervisor);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertOk();

        $history = WorkOrderStatusHistory::query()
            ->where('work_order_id', $wo->id)
            ->where('status', WorkOrderStatusEnum::IN_PROGRESS)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame((int) $supervisor->id, (int) $history->changed_by);
        $this->assertStringContainsString("By {$supervisor->full_name} on behalf of {$tech->full_name}", (string) $history->comments);

        $log = SystemLog::query()
            ->where('action', SystemLogAction::WORK_ORDER_STARTED)
            ->where('subject_id', $wo->id)
            ->firstOrFail();
        $this->assertSame((int) $supervisor->id, (int) $log->actor_id);
        $this->assertSame((int) $tech->id, (int) $log->metadata['on_behalf_of']);
        $this->assertSame($tech->full_name, $log->metadata['on_behalf_of_name']);

        $this->putJson("/api/v1/work-orders/{$ppm->id}/tasks/{$task->id}")->assertOk();
        $this->postJson("/api/v1/work-orders/{$ppm->id}/spare-parts", ['part_name' => 'Filter', 'quantity' => 1])->assertSuccessful();
    }

    public function test_supervisor_cannot_act_outside_their_department(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $otherDepartment = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true]);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, $otherDepartment);
        $wo = $this->corrective($tech, WorkOrderStatusEnum::ASSIGNED);

        Sanctum::actingAs($supervisor);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertForbidden();
    }

    public function test_a_client_closes_only_requests_they_reported(): void
    {
        Role::findByName(UserRoleEnum::CLIENT_USER, 'web')->givePermissionTo(PermissionEnum::CORRECTIVE_CLOSE);
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER);
        $otherClient = $this->makeUser(UserRoleEnum::CLIENT_USER);

        $theirs = $this->corrective(null, WorkOrderStatusEnum::PENDING_REVIEW, $otherClient);
        $mine = $this->corrective(null, WorkOrderStatusEnum::PENDING_REVIEW, $client);

        Sanctum::actingAs($client);

        $this->postJson("/api/v1/corrective-work-orders/{$theirs->id}/close")->assertForbidden();
        $this->assertSame(WorkOrderStatusEnum::PENDING_REVIEW, (int) $theirs->fresh()->status);
        $this->postJson("/api/v1/corrective-work-orders/{$mine->id}/close")->assertOk();
    }

    public function test_migration_adds_the_permissions_and_keeps_customised_roles(): void
    {
        $technician = Role::findByName(UserRoleEnum::TECHNICIAN, 'web');
        $supervisor = Role::findByName(UserRoleEnum::SUPERVISOR, 'web');
        $technician->revokePermissionTo([PermissionEnum::WORK_ORDERS_EXECUTE]);
        $supervisor->revokePermissionTo([PermissionEnum::WORK_ORDERS_EXECUTE, PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF]);
        $technician->givePermissionTo(Permission::findOrCreate('test.custom', 'web'));
        $technician->revokePermissionTo(PermissionEnum::CORRECTIVE_COMMENT);

        $migration = require database_path('migrations/2026_12_15_100000_grant_work_order_execute_permissions.php');
        $migration->up();
        $migration->up();

        $technician = $technician->fresh();
        $supervisor = $supervisor->fresh();
        $this->assertTrue($technician->hasPermissionTo(PermissionEnum::WORK_ORDERS_EXECUTE));
        $this->assertFalse($technician->hasPermissionTo(PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF));
        $this->assertTrue($technician->hasPermissionTo('test.custom'));
        $this->assertFalse($technician->hasPermissionTo(PermissionEnum::CORRECTIVE_COMMENT));
        $this->assertTrue($supervisor->hasPermissionTo(PermissionEnum::WORK_ORDERS_EXECUTE));
        $this->assertTrue($supervisor->hasPermissionTo(PermissionEnum::WORK_ORDERS_ACT_ON_BEHALF));
        $this->assertTrue($supervisor->hasPermissionTo(PermissionEnum::WORK_ORDERS_ASSIGN));
        $this->assertFalse(Role::findByName(UserRoleEnum::CLIENT_USER, 'web')->hasPermissionTo(PermissionEnum::WORK_ORDERS_EXECUTE));
    }

    private function makeUser(string $role, ?Department $department = null): User
    {
        $user = User::factory()->create([
            'current_site_id' => $this->site->id,
            'department_id' => ($department ?? $this->department)->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $this->site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }

    private function corrective(?User $assignee, int $status, ?User $reporter = null): WorkOrder
    {
        $reporter ??= $this->admin;

        return WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak',
            'status' => $status,
            'created_by' => $reporter->id,
            'reported_by' => $reporter->id,
            'assigned_to' => $assignee?->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
    }

    /**
     * @return array{0: WorkOrder, 1: MaintenanceTask}
     */
    private function ppm(User $assignee): array
    {
        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
        ]);

        $wo = WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->admin->id,
            'assigned_to' => $assignee->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ]);

        $checklist = Checklist::query()->create([
            'name' => ['en' => 'Checklist', 'ar' => 'قائمة'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $plan->checklists()->attach($checklist->id);

        $task = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Check filter', 'ar' => 'فحص'],
            'required' => true,
            'order' => 1,
        ]);
        $wo->maintenanceTasks()->attach($task->id, ['completed' => false]);

        return [$wo, $task];
    }
}
