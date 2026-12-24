<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusHistory;
use App\Services\MediaService;
use App\Services\UserService;
use App\Services\WorkOrderPhotoAttachmentService;
use App\Support\WorkOrderTransitions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-25 (BE-03, PERF-10, BE-04, DB-06, BE-21): work-order states and transactions.
 */
class WorkOrderTransitionsTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Department $department;

    private User $admin;

    private User $tech;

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
        $this->tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
    }

    public function test_a_closed_order_cannot_be_started_held_completed_or_assigned(): void
    {
        $wo = $this->corrective(WorkOrderStatusEnum::CLOSED);

        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertStatus(422);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'x', 'remarks' => 'y'])->assertStatus(422);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/complete", [])->assertStatus(422);

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/assign", ['assigned_to' => $this->tech->id])->assertStatus(422);

        $this->assertSame(WorkOrderStatusEnum::CLOSED, (int) $wo->fresh()->status);
        $this->assertSame(0, WorkOrderStatusHistory::query()->where('work_order_id', $wo->id)->count());
    }

    public function test_close_only_works_after_review(): void
    {
        Sanctum::actingAs($this->admin);

        foreach ([WorkOrderStatusEnum::SUBMITTED, WorkOrderStatusEnum::ASSIGNED, WorkOrderStatusEnum::IN_PROGRESS, WorkOrderStatusEnum::ON_HOLD] as $status) {
            $wo = $this->corrective($status);
            $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/close")->assertStatus(422);
            $this->assertSame($status, (int) $wo->fresh()->status);
        }

        $wo = $this->corrective(WorkOrderStatusEnum::PENDING_REVIEW);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/close")->assertOk();
        $this->assertSame(WorkOrderStatusEnum::CLOSED, (int) $wo->fresh()->status);
    }

    public function test_an_unassigned_order_cannot_be_completed(): void
    {
        Sanctum::actingAs($this->admin);
        $wo = $this->corrective(WorkOrderStatusEnum::SUBMITTED, null);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/complete", [])->assertStatus(422);
        $this->assertSame(WorkOrderStatusEnum::SUBMITTED, (int) $wo->fresh()->status);
    }

    public function test_a_second_hold_keeps_the_first_sla_freeze(): void
    {
        $wo = $this->corrective(WorkOrderStatusEnum::IN_PROGRESS);
        Sanctum::actingAs($this->tech);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'Part', 'remarks' => 'Ordered'])->assertOk();
        $firstFreeze = $wo->fresh()->on_hold_started_at;
        $this->assertNotNull($firstFreeze);

        $this->travel(15)->minutes();
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'Part', 'remarks' => 'Ordered'])->assertOk();

        $this->assertTrue($firstFreeze->equalTo($wo->fresh()->on_hold_started_at));
        $this->assertSame(1, WorkOrderStatusHistory::query()
            ->where('work_order_id', $wo->id)->where('status', WorkOrderStatusEnum::ON_HOLD)->count());
    }

    public function test_resume_counts_the_frozen_time_once(): void
    {
        $wo = $this->corrective(WorkOrderStatusEnum::IN_PROGRESS);
        $wo->update(['target_resolution_at' => now()->addHours(4)]);
        Sanctum::actingAs($this->tech);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'Part', 'remarks' => 'Ordered'])->assertOk();
        $this->travel(30)->minutes();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR));
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertOk();
        $afterFirst = $wo->fresh();
        $this->assertSame(30, (int) $afterFirst->sla_frozen_minutes);

        $this->travel(10)->minutes();
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertOk();

        $afterSecond = $wo->fresh();
        $this->assertSame(30, (int) $afterSecond->sla_frozen_minutes);
        $this->assertTrue($afterFirst->target_resolution_at->equalTo($afterSecond->target_resolution_at));
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $afterSecond->status);
    }

    // CC-24: changing the technician is not a way around Resume. The work stays on hold.
    public function test_changing_the_technician_keeps_the_hold_until_someone_resumes_it(): void
    {
        $wo = $this->corrective(WorkOrderStatusEnum::IN_PROGRESS);
        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'Part', 'remarks' => 'Ordered'])->assertOk();

        $heldAt = $wo->fresh()->on_hold_started_at;
        $this->travel(20)->minutes();
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN);
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/assign", ['assigned_to' => $other->id])->assertOk();

        $fresh = $wo->fresh();
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $fresh->status);
        $this->assertSame($other->id, (int) $fresh->assigned_to);
        $this->assertTrue($fresh->on_hold_started_at->equalTo($heldAt));
        $this->assertSame(0, (int) $fresh->sla_frozen_minutes);
        $this->assertSame($other->id, (int) $fresh->assignment->assigned_to);
        $this->assertSame('Ordered', $fresh->assignment->on_hold_comments);

        // Neither the admin who assigned it nor the new technician can take it out of hold.
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertForbidden();
        Sanctum::actingAs($other);
        foreach (['start', 'complete', 'set-on-progress'] as $action) {
            $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/{$action}", ['photos' => ['tmp/photo.jpg']])->assertForbidden();
        }

        // The stopped time runs from the start of the hold to the resume, across both technicians.
        $this->travel(10)->minutes();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR));
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertOk();
        $resumed = $wo->fresh();
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $resumed->status);
        $this->assertSame($other->id, (int) $resumed->assigned_to);
        $this->assertSame(30, (int) $resumed->sla_frozen_minutes);
        $this->assertNull($resumed->on_hold_started_at);
    }

    // CC-25: finished work the reviewer gives to another technician counts as open again.
    public function test_work_in_review_can_go_to_another_technician(): void
    {
        $wo = $this->corrective(WorkOrderStatusEnum::PENDING_REVIEW);
        $wo->update(['completed_at' => now()]);
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN);

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/assign", ['assigned_to' => $other->id])->assertOk();

        $fresh = $wo->fresh();
        $this->assertSame(WorkOrderStatusEnum::ASSIGNED, (int) $fresh->status);
        $this->assertSame($other->id, (int) $fresh->assigned_to);
        $this->assertNull($fresh->completed_at);
    }

    public function test_every_action_in_the_table_refuses_closed_orders(): void
    {
        foreach (array_keys(WorkOrderTransitions::ALLOWED) as $action) {
            $this->assertFalse(WorkOrderTransitions::allows($action, WorkOrderStatusEnum::CLOSED), $action);
        }
    }

    // BE-04: a user whose departments fail to save is not left behind half made.
    public function test_a_failed_user_create_leaves_no_user(): void
    {
        Sanctum::actingAs($this->admin);
        $before = User::query()->count();

        try {
            app(UserService::class)->createUser([
                'first_name' => 'Half',
                'last_name' => 'Made',
                'email' => 'half.made@example.test',
                'password' => 'password1',
                'site_ids' => [$this->site->id],
                'department_ids' => [$this->department->id, 999999],
            ], UserRoleEnum::TECHNICIAN);
            $this->fail('The create should have failed.');
        } catch (\Throwable $e) {
            // expected
        }

        $this->assertSame($before, User::query()->count());
        $this->assertNull(User::query()->where('email', 'half.made@example.test')->first());
    }

    // BE-04: an asset whose photo is refused is not saved without it.
    public function test_a_refused_asset_photo_leaves_no_asset(): void
    {
        Storage::fake(MediaService::PRIVATE_DISK);
        Storage::disk(MediaService::PRIVATE_DISK)->put('work-orders/1/other.jpg', 'x');
        $this->admin->givePermissionTo(PermissionEnum::ASSETS_REGISTER);
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/v1/assets', [
            'name' => ['en' => 'Pump', 'ar' => 'مضخة'],
            'site_id' => $this->site->id,
            'media' => [['file_url' => 'work-orders/1/other.jpg']],
        ])->assertStatus(422);

        $this->assertSame(0, Asset::query()->count());
    }

    // BE-21: photos are copied inside the save and the upload is removed only after it commits.
    public function test_a_rolled_back_photo_attach_keeps_the_upload(): void
    {
        Storage::fake('tmp');
        Storage::fake(MediaService::PRIVATE_DISK);
        $png = UploadedFile::fake()->image('leak.png')->getContent();
        Storage::disk('tmp')->put('leak.png', $png);
        Storage::disk('tmp')->put('done.png', $png);
        $wo = $this->corrective(WorkOrderStatusEnum::IN_PROGRESS);
        $service = app(WorkOrderPhotoAttachmentService::class);

        try {
            DB::transaction(function () use ($service, $wo) {
                $service->attachFromTmpPaths($wo, ['leak.png']);

                throw new \RuntimeException('later step failed');
            });
        } catch (\RuntimeException) {
            // expected
        }
        $this->assertTrue(Storage::disk('tmp')->exists('leak.png'));

        DB::transaction(fn () => $service->attachFromTmpPaths($wo, ['done.png']));
        $this->assertFalse(Storage::disk('tmp')->exists('done.png'));
        $this->assertSame(1, $wo->media()->count());
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create([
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

    private function corrective(int $status, ?User $assignee = null): WorkOrder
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
            'assigned_to' => func_num_args() >= 2 ? $assignee?->id : $this->tech->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
    }
}
