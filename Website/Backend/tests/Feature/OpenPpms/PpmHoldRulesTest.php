<?php

namespace Tests\Feature\OpenPpms;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmHoldReasonEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Models\Company;
use App\Models\Department;
use App\Models\PpmHold;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * CC-23: PPM hold rules. A spare part stops the PPM's time at once; any other reason only once
 * a supervisor approves. Stopped time moves the SLA and the PPM's due date, up to the expected end.
 */
class PpmHoldRulesTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Department $department;

    private User $admin;

    private User $tech;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        config(['system_logs.sync' => true]);
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-24 10:00:00'));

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
        $this->supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_spare_part_stops_the_time_at_once_and_moves_the_sla_and_the_due_date(): void
    {
        $wo = $this->ppm();
        $targetBefore = $wo->target_resolution_at->copy();

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDays(2))->assertOk()
            ->assertJsonPath('data.current_hold.state', 'frozen')
            ->assertJsonPath('data.current_hold.needs_approval', false);

        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        $this->assertNotNull($wo->ppm_due_frozen_since);
        $this->assertNotNull($wo->on_hold_started_at);

        $this->travel(90)->minutes();
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();

        $wo->refresh();
        $this->assertSame(90, (int) $wo->sla_frozen_minutes);
        $this->assertSame(90, (int) $wo->ppm_due_shift_minutes);
        $this->assertNull($wo->ppm_due_frozen_since);
        $this->assertTrue($wo->target_resolution_at->eq($targetBefore->copy()->addMinutes(90)));
        $this->assertNotNull(PpmHold::query()->where('work_order_id', $wo->id)->value('ended_at'));
    }

    public function test_another_reason_keeps_the_time_running_until_a_supervisor_approves(): void
    {
        Event::fake([NotificationEvent::class]);
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::OTHER, now()->addDay())->assertOk()
            ->assertJsonPath('data.current_hold.state', 'waiting_for_approval');

        $wo->refresh();
        $this->assertNull($wo->on_hold_started_at);
        $this->assertNull($wo->ppm_due_frozen_since);
        Event::assertDispatched(NotificationEvent::class, fn ($e) => $e->receiver->is($this->supervisor));

        // 30 minutes pass before the approval: they still count.
        $this->travel(30)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertOk()
            ->assertJsonPath('data.current_hold.state', 'frozen');

        $this->travel(60)->minutes();
        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();

        $wo->refresh();
        $this->assertSame(60, (int) $wo->sla_frozen_minutes);
        $this->assertSame(60, (int) $wo->ppm_due_shift_minutes);
    }

    public function test_a_rejected_hold_counts_as_if_there_had_been_none(): void
    {
        $wo = $this->ppm();
        $targetBefore = $wo->target_resolution_at->copy();

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDay())->assertOk();

        $this->travel(45)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => false])->assertStatus(422);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => false, 'note' => 'The part is in the store'])
            ->assertOk();

        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $wo->status);
        $this->assertSame(0, (int) $wo->sla_frozen_minutes);
        $this->assertSame(0, (int) $wo->ppm_due_shift_minutes);
        $this->assertNull($wo->on_hold_started_at);
        $this->assertNull($wo->ppm_due_frozen_since);
        $this->assertTrue($wo->target_resolution_at->eq($targetBefore));
        $this->assertSame(PpmHold::REJECTED, PpmHold::query()->where('work_order_id', $wo->id)->value('decision'));
        $this->assertTrue(SystemLog::query()->where('action', SystemLogAction::WORK_ORDER_PPM_HOLD_REJECTED)->exists());
    }

    public function test_only_a_supervisor_decides_and_not_on_a_hold_they_asked_for(): void
    {
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::OTHER, now()->addDay())->assertOk();
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertForbidden();

        // A supervisor who put their own PPM on hold needs another supervisor.
        $own = $this->ppm($this->supervisor);
        Sanctum::actingAs($this->supervisor);
        $this->hold($own, PpmHoldReasonEnum::OTHER, now()->addDay())->assertOk();
        $this->postJson("/api/v1/open-ppms/{$own->id}/hold/decide", ['approve' => true])->assertStatus(422);

        // A supervisor of another department does not see it.
        $other = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true]);
        $otherSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, $other);
        Sanctum::actingAs($otherSupervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertForbidden();
    }

    public function test_past_the_expected_end_the_time_runs_again_and_more_time_needs_approval(): void
    {
        Event::fake([NotificationEvent::class]);
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addHours(2))->assertOk();

        $this->travel(3)->hours();
        $this->artisan('ppm-holds:lapse')->assertSuccessful();

        $wo->refresh();
        $this->assertSame(120, (int) $wo->sla_frozen_minutes, 'Only the time up to the expected end is stopped.');
        $this->assertNull($wo->ppm_due_frozen_since);
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        Event::assertDispatched(NotificationEvent::class, fn ($e) => $e->receiver->is($this->supervisor)
            && str_contains($e->content['en'], 'passed'));

        $this->getJson("/api/v1/open-ppms/{$wo->id}")->assertOk()->assertJsonPath('data.current_hold.state', 'time_passed');

        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/extend", [
            'expected_until' => now()->addDay()->toDateTimeString(),
            'note' => 'The supplier moved the delivery',
        ])->assertOk();

        $this->travel(30)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/extension/decide", ['approve' => true])->assertOk()
            ->assertJsonPath('data.current_hold.state', 'frozen');

        $this->travel(60)->minutes();
        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();

        $wo->refresh();
        $this->assertSame(180, (int) $wo->sla_frozen_minutes, '120 before the end passed and 60 after the approval.');
        $this->assertSame(180, (int) $wo->ppm_due_shift_minutes);
    }

    public function test_the_due_date_stays_where_it_was_while_the_time_is_stopped(): void
    {
        $wo = $this->ppm();
        $wo->update(['ppm_due_date' => now()->toDateString()]);

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDays(5))->assertOk();

        // Two days later the due day has passed, but the hold stopped the time before it.
        $this->travel(2)->days();
        $wo->refresh();
        $this->assertFalse($wo->isPpmScheduleOverdue());
        $this->assertFalse(WorkOrder::query()->whereKey($wo->id)->pastPpmDeadline()->exists());

        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
        $wo->refresh();
        $this->assertSame(2 * 1440, (int) $wo->ppm_due_shift_minutes);
        $this->assertFalse($wo->isPpmScheduleOverdue());
        $this->assertFalse(WorkOrder::query()->whereKey($wo->id)->pastPpmDeadline()->exists());

        // Without a hold, the same PPM would have been late.
        $plain = $this->ppm();
        $plain->update(['ppm_due_date' => now()->subDays(2)->toDateString()]);
        $this->assertTrue($plain->fresh()->isPpmScheduleOverdue());
        $this->assertTrue(WorkOrder::query()->whereKey($plain->id)->pastPpmDeadline()->exists());
    }

    public function test_the_old_free_text_hold_waits_for_approval_and_the_approval_sets_an_end(): void
    {
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", ['reason' => 'Waiting', 'remarks' => 'Old app'])
            ->assertOk()
            ->assertJsonPath('data.current_hold.reason', PpmHoldReasonEnum::OTHER)
            ->assertJsonPath('data.current_hold.state', 'waiting_for_approval');
        $this->assertNull($wo->fresh()->on_hold_started_at);

        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertStatus(422);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", [
            'approve' => true,
            'expected_until' => now()->addHours(4)->toDateTimeString(),
        ])->assertOk()->assertJsonPath('data.current_hold.state', 'frozen');
    }

    public function test_the_corrective_endpoint_puts_a_ppm_under_the_same_rules(): void
    {
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/work-orders/{$wo->id}/set-on-hold", ['reason' => 'Waiting', 'remarks' => 'From the work order screen'])
            ->assertOk();

        $wo->refresh();
        $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->status);
        $this->assertNull($wo->on_hold_started_at, 'Not a spare part: the time keeps running.');
        $this->assertTrue(PpmHold::query()->where('work_order_id', $wo->id)->whereNull('ended_at')->exists());
    }

    public function test_the_reason_needs_an_expected_end_within_ninety_days(): void
    {
        $wo = $this->ppm();
        Sanctum::actingAs($this->tech);

        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", [
            'reason_code' => PpmHoldReasonEnum::SPARE_PART,
            'remarks' => 'Part ordered',
        ])->assertStatus(422)->assertJsonValidationErrors('expected_until');

        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDays(91))
            ->assertStatus(422)->assertJsonValidationErrors('expected_until');

        $this->hold($wo, 'coffee_break', now()->addDay())
            ->assertStatus(422)->assertJsonValidationErrors('reason_code');

        // Two reasons only: spare part and other (Moez, 24 Dec).
        $this->assertSame([PpmHoldReasonEnum::SPARE_PART, PpmHoldReasonEnum::OTHER], PpmHoldReasonEnum::all());
        $this->hold($wo, 'contractor', now()->addDay())
            ->assertStatus(422)->assertJsonValidationErrors('reason_code');
    }

    private function hold(WorkOrder $wo, string $reason, Carbon $until): \Illuminate\Testing\TestResponse
    {
        return $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", [
            'reason_code' => $reason,
            'expected_until' => $until->toDateTimeString(),
            'remarks' => 'Checked on site',
        ]);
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
        $user->assignedDepartments()->syncWithoutDetaching([($department ?? $this->department)->id]);

        return $user;
    }

    private function ppm(?User $assignee = null): WorkOrder
    {
        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
        ]);

        return WorkOrder::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $this->department->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->addDays(3)->toDateString(),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'created_by' => $this->admin->id,
            'assigned_to' => ($assignee ?? $this->tech)->id,
            'target_resolution_at' => now()->addDays(3),
            'target_response_at' => now()->addHours(4),
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ])->fresh();
    }
}
