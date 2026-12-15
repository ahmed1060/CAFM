<?php

namespace Tests\Feature\Forms;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\PermissionEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SafetyCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetMedia;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\Incident;
use App\Models\IncidentMedia;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use App\Models\WorkOrderStatusHistory;
use App\Models\WorkPermit;
use App\Models\WorkPermitTask;
use App\Services\MediaService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-23 server half (plan 1.B): what a form sends is what the server stores.
 */
class FieldsAgreeTest extends TestCase
{
    use RefreshDatabase;

    private const NAME = ['en' => 'Test record', 'ar' => 'Test record'];

    /** A 1x1 PNG. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    private Company $company;

    private Site $site;

    private Department $department;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('tmp');
        Storage::fake('public');
        Storage::fake(MediaService::PRIVATE_DISK);
        $this->seed(RolePermissionSeeder::class);

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = $this->makeSite();
        $this->department = Department::query()->create(['name' => ['en' => 'Maintenance', 'ar' => 'صيانة'], 'active' => true]);
        $this->admin = $this->makeUser(UserRoleEnum::ADMIN);
        $this->admin->givePermissionTo([PermissionEnum::ASSETS_REGISTER, PermissionEnum::ASSETS_EDIT]);
    }

    // FRM-03: the completion note is stored.
    public function test_completing_a_corrective_order_stores_its_notes(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $wo = $this->corrective($tech, WorkOrderStatusEnum::IN_PROGRESS);
        WorkOrderMedia::query()->create(['work_order_id' => $wo->id, 'file_url' => 'work-orders/x.png', 'uploaded_by' => $tech->id]);
        Sanctum::actingAs($tech);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/complete", ['notes' => 'Replaced the valve'])->assertOk();

        $this->assertSame('Replaced the valve', $this->latestComment($wo, WorkOrderStatusEnum::PENDING_REVIEW));
    }

    // FRM-04: the PPM hold remarks are stored.
    public function test_putting_a_ppm_on_hold_stores_its_remarks(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        [$wo] = $this->ppm($tech);
        Sanctum::actingAs($tech);

        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", ['reason' => 'No access'])->assertStatus(422);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", ['reason' => 'No access', 'remarks' => 'Room locked'])->assertOk();

        $this->assertSame('Room locked', $this->latestComment($wo, WorkOrderStatusEnum::ON_HOLD));
    }

    // FRM-05: an incident edit that sends its photos back does not copy them; removed photos go.
    public function test_editing_an_incident_keeps_one_copy_of_each_photo_and_removes_the_ones_taken_out(): void
    {
        Sanctum::actingAs($this->admin);
        $incident = $this->incident('A');
        $other = $this->incident('B');
        $kept = $this->incidentPhoto($incident, 'kept');
        $dropped = $this->incidentPhoto($incident, 'dropped');
        $othersPhoto = $this->incidentPhoto($other, 'other');
        Storage::disk('tmp')->put('upload/new.png', $this->png());

        $this->putJson("/api/v1/incidents/{$incident->id}", [
            'media' => [MediaService::fileUrl($kept->file_url), $dropped->file_url, 'upload/new.png'],
        ])->assertOk();
        $this->assertSame(3, IncidentMedia::query()->where('incident_id', $incident->id)->count());

        $this->putJson("/api/v1/incidents/{$incident->id}", [
            'media' => [MediaService::fileUrl($kept->file_url)],
            'removed_media_ids' => [$dropped->id, $othersPhoto->id],
        ])->assertOk();

        $this->assertNull(IncidentMedia::query()->find($dropped->id));
        $this->assertNotNull(IncidentMedia::query()->find($othersPhoto->id));
        $this->assertSame(2, IncidentMedia::query()->where('incident_id', $incident->id)->count());
    }

    // FRM-05: same for assets.
    public function test_editing_an_asset_keeps_one_copy_of_each_photo_and_removes_the_ones_taken_out(): void
    {
        Sanctum::actingAs($this->admin);
        $asset = $this->asset();
        $kept = AssetMedia::query()->create(['asset_id' => $asset->id, 'file_url' => 'assets/kept.png', 'uploaded_by' => $this->admin->id, 'uploaded_at' => now()]);
        $dropped = AssetMedia::query()->create(['asset_id' => $asset->id, 'file_url' => 'assets/dropped.png', 'uploaded_by' => $this->admin->id, 'uploaded_at' => now()]);
        Storage::disk(MediaService::PRIVATE_DISK)->put('assets/kept.png', $this->png());

        $this->putJson("/api/v1/assets/{$asset->id}", [
            'media' => [
                ['file_url' => MediaService::fileUrl($kept->file_url)],
                ['file_url' => $dropped->file_url],
            ],
        ])->assertOk();
        $this->assertSame(2, AssetMedia::query()->where('asset_id', $asset->id)->count());

        $this->putJson("/api/v1/assets/{$asset->id}", ['removed_media_ids' => [$dropped->id]])
            ->assertOk()
            ->assertJsonCount(1, 'data.media');

        $this->assertSame([$kept->id], AssetMedia::query()->where('asset_id', $asset->id)->pluck('id')->all());
    }

    // FRM-07: one password rule, at least 8 characters, no other demands.
    public function test_every_password_form_uses_the_same_rule(): void
    {
        $user = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $user->forceFill(['password' => Hash::make('old-password')])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'old-password', 'password' => 'short12', 'password_confirmation' => 'short12',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'old-password', 'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertOk();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => $user->email, 'reset_token' => 'x', 'password' => 'short12', 'password_confirmation' => 'short12',
        ])->assertStatus(422)->assertJsonValidationErrors('password');

        Sanctum::actingAs($this->superAdmin());
        $this->putJson("/api/v1/users/{$user->id}", ['password' => 'short12'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->postJson('/api/v1/users', [
            'first_name' => 'New', 'last_name' => 'User', 'email' => 'new.user@example.test',
            'password' => 'short12', 'role' => UserRoleEnum::TECHNICIAN,
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    // FRM-08: asset notes are stored and returned.
    public function test_asset_notes_are_stored_and_returned(): void
    {
        Sanctum::actingAs($this->admin);

        $id = $this->postJson('/api/v1/assets', [
            'name' => ['en' => 'Pump', 'ar' => 'مضخة'],
            'site_id' => $this->site->id,
            'notes' => 'Behind the blue door',
        ])->assertSuccessful()->assertJsonPath('data.notes', 'Behind the blue door')->json('data.id');

        $this->putJson("/api/v1/assets/{$id}", ['notes' => 'Moved to the roof'])
            ->assertOk()->assertJsonPath('data.notes', 'Moved to the roof');
        $this->assertSame('Moved to the roof', Asset::query()->find($id)->notes);
    }

    // FRM-10: the site picked on screen is used on create when the user may use it.
    public function test_create_uses_the_site_picked_on_screen(): void
    {
        $second = $this->makeSite();
        $outside = $this->makeSite();
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $supervisor->assignedSites()->syncWithoutDetaching([$second->id => ['is_primary' => false, 'joined_at' => now()]]);
        $supervisor->givePermissionTo(PermissionEnum::ASSETS_REGISTER);
        Sanctum::actingAs($supervisor);

        $picked = $this->postJson('/api/v1/assets', ['name' => ['en' => 'Pump', 'ar' => 'مضخة'], 'site_id' => $second->id]);
        $picked->assertSuccessful();
        $picked = $picked->json('data.id');
        $this->assertSame($second->id, (int) Asset::query()->find($picked)->site_id);

        $current = $this->postJson('/api/v1/assets', ['name' => ['en' => 'Fan', 'ar' => 'مروحة']])
            ->assertSuccessful()->json('data.id');
        $this->assertSame($this->site->id, (int) Asset::query()->find($current)->site_id);

        $this->postJson('/api/v1/assets', ['name' => ['en' => 'Valve', 'ar' => 'صمام'], 'site_id' => $outside->id])
            ->assertForbidden();
    }

    // FRM-11: a user's name and email can be changed but not blanked.
    public function test_a_user_edit_cannot_blank_name_or_email(): void
    {
        $user = $this->makeUser(UserRoleEnum::TECHNICIAN);
        Sanctum::actingAs($this->superAdmin());

        $this->putJson("/api/v1/users/{$user->id}", ['first_name' => '', 'last_name' => null, 'email' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email']);

        $fresh = $user->fresh();
        $this->assertSame($user->first_name, $fresh->first_name);
        $this->assertSame($user->email, $fresh->email);
    }

    // FRM-12: work types are checked and an edit that leaves them out keeps them.
    public function test_work_permit_tasks_keep_their_work_type(): void
    {
        Sanctum::actingAs($this->admin);
        $category = AssetCategory::query()->create(['name' => ['en' => 'HVAC', 'ar' => 'تكييف']]);
        $permit = WorkPermit::query()->create([
            'site_id' => $this->site->id,
            'asset_category_id' => $category->id,
            'checklist_number' => 'WP-TEST-1',
            'name' => 'Roof work',
            'category' => SafetyCategoryEnum::all()[0],
        ]);
        $task = WorkPermitTask::query()->create([
            'work_permit_id' => $permit->id,
            'work_type' => WorkPermitWorkTypeEnum::WORKING_AT_HEIGHTS,
            'name' => ['en' => 'Harness', 'ar' => 'حزام'],
            'order' => 1,
        ]);

        $this->putJson("/api/v1/work-permits/{$permit->id}", [
            'tasks' => [['id' => $task->id, 'work_type' => 999, 'name' => ['en' => 'Harness', 'ar' => 'حزام']]],
        ])->assertStatus(422)->assertJsonValidationErrors('tasks.0.work_type');
        $this->postJson('/api/v1/work-permits', [
            'site_id' => $this->site->id, 'asset_category_id' => $category->id, 'name' => 'Other', 'category' => SafetyCategoryEnum::all()[0],
            'tasks' => [['work_type' => 999, 'name' => ['en' => 'A', 'ar' => 'A']]],
        ])->assertStatus(422)->assertJsonValidationErrors('tasks.0.work_type');

        $this->putJson("/api/v1/work-permits/{$permit->id}", [
            'tasks' => [['id' => $task->id, 'name' => ['en' => 'Harness on', 'ar' => 'حزام']]],
        ])->assertOk();

        $fresh = WorkPermitTask::query()->find($task->id);
        $this->assertNotNull($fresh);
        $this->assertSame(WorkPermitWorkTypeEnum::WORKING_AT_HEIGHTS, (int) $fresh->work_type);
        $this->assertSame('Harness on', $fresh->getTranslation('name', 'en'));
    }

    // FRM-13: ticking a PPM task keeps its notes unless new notes are sent.
    public function test_ticking_a_ppm_task_keeps_its_notes(): void
    {
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        [$wo, $task] = $this->ppm($tech);
        $wo->maintenanceTasks()->updateExistingPivot($task->id, ['notes' => 'Filter was dirty']);
        Sanctum::actingAs($tech);

        $this->putJson("/api/v1/work-orders/{$wo->id}/tasks/{$task->id}")->assertOk();
        $this->assertSame('Filter was dirty', $this->taskNotes($wo, $task));

        $this->putJson("/api/v1/work-orders/{$wo->id}/tasks/{$task->id}", ['notes' => 'Replaced the filter'])->assertOk();
        $this->assertSame('Replaced the filter', $this->taskNotes($wo, $task));

        $this->putJson("/api/v1/work-orders/{$wo->id}/tasks/{$task->id}", ['notes' => str_repeat('x', 1001)])
            ->assertStatus(422);
    }

    private function taskNotes(WorkOrder $wo, MaintenanceTask $task): ?string
    {
        return $wo->maintenanceTasks()->whereKey($task->id)->first()?->pivot->notes;
    }

    private function latestComment(WorkOrder $wo, int $status): ?string
    {
        return WorkOrderStatusHistory::query()
            ->where('work_order_id', $wo->id)
            ->where('status', $status)
            ->latest('id')
            ->value('comments');
    }

    private function png(): string
    {
        return (string) base64_decode(self::PNG);
    }

    private function incident(string $suffix): Incident
    {
        return Incident::query()->create([
            'site_id' => $this->site->id,
            'title' => 'Test incident',
            'type' => 'Test type',
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'severity' => IncidentSeverityEnum::MINOR,
            'incident_number' => "TEST-INC-{$this->site->id}-{$suffix}",
            'status' => IncidentStatusEnum::REPORTED,
        ]);
    }

    private function incidentPhoto(Incident $incident, string $name): IncidentMedia
    {
        $path = "incidents/{$incident->id}/{$name}.png";
        Storage::disk(MediaService::PRIVATE_DISK)->put($path, $this->png());

        return $incident->media()->create(['file_url' => $path, 'uploaded_by' => $this->admin->id, 'uploaded_at' => now()]);
    }

    private function asset(): Asset
    {
        return Asset::query()->create([
            'serial_number' => 'TEST-ASSET-'.Str::upper(Str::random(6)),
            'name' => self::NAME,
            'site_id' => $this->site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);
    }

    private function makeSite(): Site
    {
        return Site::query()->create([
            'company_id' => $this->company->id,
            'name' => self::NAME,
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);

        return $user;
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create([
            'company_id' => $this->company->id,
            'current_site_id' => $this->site->id,
            'department_id' => $this->department->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $this->site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }

    private function corrective(User $assignee, int $status): WorkOrder
    {
        return WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak',
            'status' => $status,
            'created_by' => $this->admin->id,
            'reported_by' => $this->admin->id,
            'assigned_to' => $assignee->id,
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
