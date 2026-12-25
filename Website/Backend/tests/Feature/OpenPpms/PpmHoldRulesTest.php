<?php

namespace Tests\Feature\OpenPpms;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PermissionEnum;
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
 * a supervisor approves, from when it was asked for. Stopped time moves the SLA and the PPM's due date, up to the expected end.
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
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();

        $wo->refresh();
        $this->assertSame(90, (int) $wo->sla_frozen_minutes);
        $this->assertSame(90, (int) $wo->ppm_due_shift_minutes);
        $this->assertNull($wo->ppm_due_frozen_since);
        $this->assertTrue($wo->target_resolution_at->eq($targetBefore->copy()->addMinutes(90)));
        $this->assertNotNull(PpmHold::query()->where('work_order_id', $wo->id)->value('ended_at'));
    }

    public function test_holding_twice_keeps_the_first_hold_and_its_time(): void
    {
        foreach ([PpmHoldReasonEnum::SPARE_PART => 90, PpmHoldReasonEnum::OTHER => 0] as $reason => $stopped) {
            $wo = $this->ppm();
            $targetBefore = $wo->target_resolution_at->copy();
            $until = now()->addDays(2);

            Sanctum::actingAs($this->tech);
            $this->hold($wo, $reason, $until)->assertOk();
            $first = $wo->fresh();

            // A double tap, or the app sending it again: with another end and another reason.
            $this->travel(30)->minutes();
            $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDays(9))->assertOk();

            $again = $wo->fresh();
            $this->assertEquals($first->on_hold_started_at, $again->on_hold_started_at);
            $this->assertEquals($first->ppm_due_frozen_since, $again->ppm_due_frozen_since);
            $this->assertEquals($first->target_resolution_at, $again->target_resolution_at);
            $hold = PpmHold::query()->where('work_order_id', $wo->id)->sole();
            $this->assertSame($reason, $hold->reason);
            $this->assertTrue($hold->expected_until->eq($until));

            // The time that counts runs from the first tap, once.
            $this->travel(60)->minutes();
            Sanctum::actingAs($this->supervisor);
            $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
            $wo->refresh();
            $this->assertSame($stopped, (int) $wo->sla_frozen_minutes);
            $this->assertSame($stopped, (int) $wo->ppm_due_shift_minutes);
            $this->assertTrue($wo->target_resolution_at->eq($targetBefore->copy()->addMinutes($stopped)));
        }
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

        // 30 minutes pass before the approval: the technician does not lose them (Moez, 24 Dec).
        $this->travel(30)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertOk()
            ->assertJsonPath('data.current_hold.state', 'frozen');

        $this->travel(60)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();

        $wo->refresh();
        $this->assertSame(90, (int) $wo->sla_frozen_minutes);
        $this->assertSame(90, (int) $wo->ppm_due_shift_minutes);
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
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();

        $wo->refresh();
        $this->assertSame(210, (int) $wo->sla_frozen_minutes, '120 before the end passed and 90 from the request for more time.');
        $this->assertSame(210, (int) $wo->ppm_due_shift_minutes);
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

        Sanctum::actingAs($this->supervisor);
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

    public function test_the_technician_cannot_take_a_ppm_out_of_hold_by_any_way(): void
    {
        $wo = $this->ppm();
        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDay())->assertOk();

        foreach ([
            "open-ppms/{$wo->id}/set-on-progress",
            "work-orders/{$wo->id}/set-on-progress",
            "corrective-work-orders/{$wo->id}/set-on-progress",
            "corrective-work-orders/{$wo->id}/start",
            "open-ppms/{$wo->id}/complete",
            "corrective-work-orders/{$wo->id}/complete",
        ] as $path) {
            // With a photo, so finishing is refused for the hold and not for a missing photo.
            $this->postJson("/api/v1/{$path}", ['photos' => ['tmp/photo.jpg']])->assertForbidden();
            $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $wo->fresh()->status, $path);
        }

        // An admin may act for the technician, but resuming is not theirs by default either.
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertForbidden();
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertForbidden();

        // Whoever is given the permission can.
        $this->admin->givePermissionTo(PermissionEnum::WORK_ORDERS_RESUME);
        Sanctum::actingAs($this->admin->fresh());
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $wo->fresh()->status);
    }

    // CC-24: the hold goes on with the new technician, one by one or in bulk.
    public function test_changing_the_technician_keeps_the_hold_and_the_stopped_time(): void
    {
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $single = $this->ppm();
        $bulk = $this->ppm();
        Sanctum::actingAs($this->tech);
        $this->hold($single, PpmHoldReasonEnum::SPARE_PART, now()->addDay())->assertOk();
        $this->hold($bulk, PpmHoldReasonEnum::SPARE_PART, now()->addDay())->assertOk();

        $this->travel(20)->minutes();
        Event::fake([NotificationEvent::class]);
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/work-orders/{$single->id}/assign", ['assigned_to' => $other->id])->assertOk();
        $this->postJson('/api/v1/open-ppms/bulk', ['action' => 'assign', 'ids' => [$bulk->id], 'assigned_to' => $other->id])
            ->assertOk()->assertJsonPath('succeeded', [$bulk->id]);
        Event::assertDispatched(NotificationEvent::class, fn ($e) => $e->receiver->is($other)
            && str_contains(is_array($e->content) ? $e->content['en'] : $e->content, 'on hold'));

        foreach ([$single, $bulk] as $wo) {
            $fresh = $wo->fresh();
            $this->assertSame(WorkOrderStatusEnum::ON_HOLD, (int) $fresh->status);
            $this->assertSame($other->id, (int) $fresh->assigned_to);
            $this->assertNotNull($fresh->ppm_due_frozen_since);
            $this->assertSame(1, PpmHold::query()->where('work_order_id', $wo->id)->whereNull('ended_at')->count());

            Sanctum::actingAs($other);
            $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertForbidden();
            $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/start")->assertForbidden();
        }

        $this->travel(10)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$single->id}/set-on-progress")->assertOk();
        $single->refresh();
        $this->assertSame(WorkOrderStatusEnum::IN_PROGRESS, (int) $single->status);
        $this->assertSame(30, (int) $single->ppm_due_shift_minutes);
        $this->assertSame(30, (int) $single->sla_frozen_minutes);

        // Rejected: the new technician never started it, so it goes back to Assigned.
        $this->postJson("/api/v1/open-ppms/{$bulk->id}/hold/decide", ['approve' => false, 'note' => 'The part is in the store'])
            ->assertOk();
        $bulk->refresh();
        $this->assertSame(WorkOrderStatusEnum::ASSIGNED, (int) $bulk->status);
        $this->assertSame($other->id, (int) $bulk->assigned_to);
        $this->assertSame(0, (int) $bulk->ppm_due_shift_minutes);
    }

    public function test_a_hold_waiting_for_approval_goes_on_when_the_technician_changes(): void
    {
        $other = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $wo = $this->ppm();
        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::OTHER, now()->addDay())->assertOk();

        $this->travel(15)->minutes();
        Sanctum::actingAs($this->admin);
        $this->postJson("/api/v1/work-orders/{$wo->id}/assign", ['assigned_to' => $other->id])->assertOk();
        $this->assertNull($wo->fresh()->ppm_due_frozen_since);

        // The approval still stops the time from when the hold was asked for.
        $this->travel(15)->minutes();
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertOk();
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
        $this->assertSame(30, (int) $wo->fresh()->ppm_due_shift_minutes);
    }

    public function test_the_technician_hears_when_their_ppm_is_resumed(): void
    {
        $wo = $this->ppm();
        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDay())->assertOk();

        Event::fake([NotificationEvent::class]);
        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
        Event::assertDispatched(NotificationEvent::class, fn ($e) => $e->receiver->is($this->tech)
            && $e->title['en'] === 'Work was resumed');
    }

    public function test_the_expected_end_is_the_moment_the_sender_meant_whatever_its_zone(): void
    {
        $end = now()->addHour();
        $utc = $end->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-hold", [
            'reason_code' => PpmHoldReasonEnum::SPARE_PART,
            'expected_until' => $utc,
            'remarks' => 'Part ordered',
        ])->assertOk();
        $hold = PpmHold::query()->where('work_order_id', $wo->id)->firstOrFail();
        $this->assertTrue($hold->expected_until->equalTo($end), (string) $hold->expected_until);

        $this->travel(5)->minutes();
        $this->artisan('ppm-holds:lapse')->assertSuccessful();
        $this->assertTrue($hold->fresh()->isFrozen(), 'The hour is not over.');

        // The same for more time, and for the end a supervisor gives.
        $later = $end->copy()->addHours(3);
        $laterUtc = $later->copy()->utc()->format('Y-m-d\TH:i:s.v\Z');
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/extend", ['expected_until' => $laterUtc, 'note' => 'Late delivery'])->assertOk();
        $this->assertTrue($hold->fresh()->extension_until->equalTo($later));

        Sanctum::actingAs($this->supervisor);
        $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true, 'expected_until' => $laterUtc])->assertOk();
        $this->assertTrue($hold->fresh()->expected_until->equalTo($later));
        $this->assertNull($hold->fresh()->extension_until, 'The new end answers the request for more time.');
    }

    public function test_the_supervisor_hears_about_a_spare_part_hold(): void
    {
        Event::fake([NotificationEvent::class]);
        $wo = $this->ppm();

        Sanctum::actingAs($this->tech);
        $this->hold($wo, PpmHoldReasonEnum::SPARE_PART, now()->addDay())->assertOk();

        Event::assertDispatched(NotificationEvent::class, fn ($e) => $e->receiver->is($this->supervisor)
            && str_contains($e->content['en'], 'reject'));
    }

    public function test_an_approval_after_the_expected_end_takes_a_new_end_and_stops_the_time_again(): void
    {
        foreach (PpmHoldReasonEnum::all() as $reason) {
            $wo = $this->ppm();
            Sanctum::actingAs($this->tech);
            $this->hold($wo, $reason, now()->addHour())->assertOk();

            $this->travel(2)->hours();
            $this->artisan('ppm-holds:lapse')->assertSuccessful();

            Sanctum::actingAs($this->supervisor);
            $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", ['approve' => true])->assertStatus(422);
            $this->postJson("/api/v1/open-ppms/{$wo->id}/hold/decide", [
                'approve' => true,
                'expected_until' => now()->addDay()->toDateTimeString(),
            ])->assertOk()->assertJsonPath('data.current_hold.state', 'frozen');

            $this->travel(30)->minutes();
            $this->postJson("/api/v1/open-ppms/{$wo->id}/set-on-progress")->assertOk();
            // 120 minutes before the approval and 30 after: the approval covers the whole hold.
            $this->assertSame(150, (int) $wo->fresh()->ppm_due_shift_minutes, $reason);
        }
    }

    public function test_sla_alerts_go_on_while_a_hold_does_not_stop_the_time(): void
    {
        $waiting = $this->ppm();
        $stopped = $this->ppm();
        Sanctum::actingAs($this->tech);
        $this->hold($waiting, PpmHoldReasonEnum::OTHER, now()->addDays(9))->assertOk();
        $this->hold($stopped, PpmHoldReasonEnum::SPARE_PART, now()->addDays(9))->assertOk();

        $this->travel(4)->days();
        $this->artisan('sla:alert-breaches')->assertSuccessful();

        $this->assertNotNull($waiting->fresh()->sla_resolution_breach_notified_at);
        $this->assertNull($stopped->fresh()->sla_resolution_breach_notified_at);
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
