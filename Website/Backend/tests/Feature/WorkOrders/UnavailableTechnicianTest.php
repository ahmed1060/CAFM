<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmHoldReasonEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\Department;
use App\Models\PpmHold;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Services\UserService;
use App\Support\OpenPpmExportQuery;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * CC-28: when the system takes a technician off open work, the work says so until it is assigned
 * again, and work on hold stays on hold.
 */
class UnavailableTechnicianTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Department $department;

    private Department $otherDepartment;

    private User $admin;

    private User $supervisor;

    private User $tech;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00'));

        $company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->department = Department::query()->create(['name' => ['en' => 'Maintenance', 'ar' => 'صيانة'], 'active' => true]);
        $this->otherDepartment = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true]);
        $this->admin = $this->makeUser(UserRoleEnum::ADMIN);
        $this->supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
        $this->tech = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $this->other = $this->makeUser(UserRoleEnum::TECHNICIAN);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_ppm_on_hold_stays_on_hold_and_asks_for_a_new_technician(): void
    {
        $wo = $this->order(WorkOrderTypeEnum::PPM);
        $this->holdPpm($wo, PpmHoldReasonEnum::SPARE_PART);
        $frozenSince = $wo->refresh()->ppm_due_frozen_since;

        $this->travel(20)->minutes();
        $this->suspend($this->tech);

        $wo->refresh();
        $this->assertNull($wo->assigned_to);
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        $this->assertTrue($wo->ppm_due_frozen_since->eq($frozenSince));
        $this->assertSame(0, (int) $wo->ppm_due_shift_minutes);
        $this->assertSame(1, PpmHold::query()->where('work_order_id', $wo->id)->whereNull('ended_at')->count());

        Sanctum::actingAs($this->supervisor);
        $this->getJson("/api/v1/open-ppms/{$wo->id}")->assertOk()
            ->assertJsonPath('data.current_hold.state', 'frozen')
            ->assertJsonPath('data.technician_unavailable.reason', 'technician_not_active')
            ->assertJsonPath('data.technician_unavailable.technician_name', $this->tech->full_name);
        $row = collect($this->getJson('/api/v1/open-ppms')->assertOk()->json('data'))->firstWhere('id', $wo->id);
        $this->assertSame('technician_not_active', $row['technician_unavailable']['reason']);

        // Nobody has it: it can't go on until somebody does.
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")
            ->assertStatus(422)->assertJsonValidationErrors('assigned_to');
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->fresh()->status);

        $this->travel(10)->minutes();
        $this->postJson("/api/v1/work-orders/{$wo->id}/assign", ['assigned_to' => $this->other->id])->assertOk();
        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        $this->assertSame($this->other->id, (int) $wo->assigned_to);
        $this->assertNull($wo->technician_unavailable_at);
        $this->assertNull($wo->unavailable_technician_id);
        $this->getJson("/api/v1/open-ppms/{$wo->id}")->assertOk()->assertJsonPath('data.technician_unavailable', null);

        // The whole hold counts, from when it was asked for.
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $wo->status);
        $this->assertSame(30, (int) $wo->ppm_due_shift_minutes);
    }

    public function test_the_open_ppms_list_shows_work_on_hold_without_a_filter(): void
    {
        $held = $this->order(WorkOrderTypeEnum::PPM);
        $running = $this->order(WorkOrderTypeEnum::PPM);
        $this->holdPpm($held, PpmHoldReasonEnum::SPARE_PART);

        Sanctum::actingAs($this->supervisor);
        $ids = fn (string $query) => collect($this->getJson('/api/v1/open-ppms'.$query)->assertOk()->json('data'))
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([$held->id, $running->id], $ids(''));
        $this->assertSame([$held->id], $ids('?status='.WorkOrderStatusEnum::ON_HOLD));

        // The Excel export and the dashboard's Open PPMs card count the same work.
        $this->assertEqualsCanonicalizing([$held->id, $running->id], OpenPpmExportQuery::build($this->supervisor, [])->pluck('id')->all());
        $this->getJson('/api/v1/reports/dashboard')->assertOk()->assertJsonPath('kpis.open_ppms_pending', 2);
    }

    public function test_a_hold_rejected_before_the_re_assign_sends_the_ppm_to_the_queue(): void
    {
        $wo = $this->order(WorkOrderTypeEnum::PPM);
        $this->holdPpm($wo, PpmHoldReasonEnum::OTHER);
        $this->suspend($this->tech);

        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => false, 'note' => 'No need to wait'])->assertOk();

        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::SUBMITTED, (int) $wo->status);
        $this->assertTrue($wo->needsReassign());
    }

    public function test_a_corrective_on_hold_stays_on_hold_until_someone_else_has_it(): void
    {
        $wo = $this->order(WorkOrderTypeEnum::CORRECTIVE);
        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-hold", ['reason' => 'Waiting', 'remarks' => 'Waiting for the part'])->assertOk();
        $this->assertSame(1, WorkOrderAssignment::query()->where('work_order_id', $wo->id)->count());

        $this->travel(15)->minutes();
        app(UserService::class)->removeSite($this->tech, $this->site->id);

        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        $this->assertNull($wo->assigned_to);
        $this->assertNotNull($wo->on_hold_started_at);

        Sanctum::actingAs($this->supervisor);
        $this->getJson("/api/v1/corrective-work-orders/{$wo->id}")->assertOk()
            ->assertJsonPath('data.technician_unavailable.reason', 'technician_left_site')
            ->assertJsonPath('data.technician_unavailable.technician_name', $this->tech->full_name);
        $row = collect($this->getJson('/api/v1/corrective-work-orders')->assertOk()->json('data'))->firstWhere('id', $wo->id);
        $this->assertSame('technician_left_site', $row['technician_unavailable']['reason']);

        foreach (['set-on-progress', 'start'] as $step) {
            $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/{$step}")->assertStatus(422);
        }
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->fresh()->status);

        // It had an assignment row before: assigning again must not trip over it.
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/assign", ['assigned_to' => $this->other->id])->assertOk()
            ->assertJsonPath('data.technician_unavailable', null);
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->fresh()->status);

        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/set-on-progress")->assertOk();
        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $wo->status);
        $this->assertSame(15, (int) $wo->sla_frozen_minutes);
    }

    public function test_work_that_is_not_on_hold_goes_back_to_the_queue_with_the_flag(): void
    {
        $ppm = $this->order(WorkOrderTypeEnum::PPM);
        $corrective = $this->order(WorkOrderTypeEnum::CORRECTIVE);
        foreach ([$ppm, $corrective] as $wo) {
            WorkOrderAssignment::query()->create(['work_order_id' => $wo->id, 'assigned_to' => $this->tech->id, 'assigned_by' => $this->admin->id]);
        }
        app(UserService::class)->delete($this->tech);

        Sanctum::actingAs($this->supervisor);
        foreach ([[$ppm, 'open-ppms', 'work-orders'], [$corrective, 'corrective-work-orders', 'corrective-work-orders']] as [$wo, $show, $assign]) {
            $this->assertSame(WorkOrderStatusEnum::SUBMITTED, (int) $wo->refresh()->status);
            // The name stays readable after the account is deleted.
            $this->getJson("/api/v1/{$show}/{$wo->id}")->assertOk()
                ->assertJsonPath('data.technician_unavailable.reason', 'technician_deleted')
                ->assertJsonPath('data.technician_unavailable.technician_name', $this->tech->full_name);

            $this->postJson("/api/v1/{$assign}/{$wo->id}/assign", ['assigned_to' => $this->other->id])->assertOk();
            $this->assertSame(WorkOrderStatusEnum::ASSIGNED, (int) $wo->refresh()->status);
            $this->assertFalse($wo->needsReassign());
            $this->assertSame($this->other->id, (int) WorkOrderAssignment::query()->where('work_order_id', $wo->id)->value('assigned_to'));
        }
    }

    /** The Deactivate button on the user's page has its own endpoint, which used to skip the rule. */
    public function test_the_deactivate_button_flags_the_technicians_work(): void
    {
        $open = $this->order(WorkOrderTypeEnum::PPM);
        $held = $this->order(WorkOrderTypeEnum::PPM);
        $this->holdPpm($held, PpmHoldReasonEnum::SPARE_PART);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $this->patchJson("/api/v1/users/{$this->tech->id}/status", ['status' => UserStatusEnum::INACTIVE])->assertOk();

        foreach ([$open, $held] as $workOrder) {
            $this->assertNull($workOrder->refresh()->assigned_to);
            $this->assertSame($this->tech->id, (int) $workOrder->unavailable_technician_id);
        }
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $held->status);
    }

    public function test_a_plan_moved_to_another_department_keeps_the_hold_and_asks_for_a_technician(): void
    {
        $wo = $this->order(WorkOrderTypeEnum::PPM);
        $this->holdPpm($wo, PpmHoldReasonEnum::SPARE_PART);

        $plan = $wo->ppmPlan;
        $plan->update(['department_id' => $this->otherDepartment->id]);
        app(\App\Services\WorkOrderService::class)->followPlanDepartment($plan->fresh(), $this->admin);

        $wo->refresh();
        $this->assertSame($this->otherDepartment->id, (int) $wo->department_id);
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        $this->assertNull($wo->assigned_to);
        $this->assertSame('plan_moved_department', $wo->technician_unavailable_reason);
        $this->assertNotNull($wo->ppm_due_frozen_since);
    }

    public function test_work_nobody_was_taken_off_shows_no_flag(): void
    {
        $wo = $this->order(WorkOrderTypeEnum::PPM, ['assigned_to' => null, 'status' => WorkOrderStatusEnum::SUBMITTED]);
        $finished = $this->order(WorkOrderTypeEnum::PPM, ['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
        $this->suspend($this->tech);

        $this->assertNull($wo->fresh()->technicianUnavailableSummary());
        $this->assertNull($finished->fresh()->technicianUnavailableSummary());
        $this->assertSame($this->tech->id, (int) $finished->fresh()->assigned_to);
    }

    private function suspend(User $user): void
    {
        app(UserService::class)->updateUser($user, ['status' => UserStatusEnum::SUSPENDED]);
    }

    private function holdPpm(WorkOrder $wo, string $reason): void
    {
        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", [
            'reason_code' => $reason,
            'expected_until' => now()->addDays(2)->toDateTimeString(),
            'remarks' => 'Checked on site',
        ])->assertOk();
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create([
            'current_site_id' => $this->site->id,
            'department_id' => $this->department->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([$this->site->id => ['is_primary' => true, 'joined_at' => now()]]);
        $user->assignedDepartments()->syncWithoutDetaching([$this->department->id]);

        return $user;
    }

    /** @param  array<string, mixed>  $overrides */
    private function order(int $type, array $overrides = []): WorkOrder
    {
        $plan = $type === WorkOrderTypeEnum::PPM ? PpmPlan::query()->create([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
        ]) : null;

        return WorkOrder::query()->create(array_merge([
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
            'ppm_plan_id' => $plan?->id,
            'ppm_due_date' => $plan ? now()->addDays(3)->toDateString() : null,
            'work_order_type' => $type,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Work',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->admin->id,
            'reported_by' => $this->admin->id,
            'assigned_to' => $this->tech->id,
            'target_resolution_at' => now()->addDays(3),
            'target_response_at' => now()->addHours(4),
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ], $overrides))->fresh();
    }
}
