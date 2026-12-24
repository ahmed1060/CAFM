<?php

namespace Tests\Feature\Industrial;

use App\Enums\FrequencyEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MeterReadingSourceEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\AssetPpmSchedule;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S4: PPM by running hours, calendar or whichever first, per machine.
 */
class RunningHoursPpmTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    private int $planSerial = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-13 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A plan counted per machine gets a checklist covering each machine, unless $withChecklist is false. */
    private function plan(Site $site, array $assets, array $attrs = [], bool $withChecklist = true): PpmPlan
    {
        $this->planSerial++;
        $plan = PpmPlan::query()->create(array_merge([
            'plan_number' => 'T-PPM-'.$this->planSerial,
            'name' => ['en' => 'Seamer 500 h', 'ar' => 'Seamer 500 h'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
        ], $attrs));
        $plan->assets()->attach(collect($assets)->pluck('id')->all());
        $machineSchedule = ($attrs['hours_interval'] ?? null) !== null || ($attrs['calendar_every'] ?? null) !== null;
        if ($withChecklist && $machineSchedule) {
            foreach ($assets as $asset) {
                $plan->checklists()->attach($this->makeChecklist($site, $asset, 'Checks '.$this->planSerial.'-'.$asset->id)->id);
            }
        }

        return $plan;
    }

    private function read(Asset $asset, float $reading, array $extra = [])
    {
        return $this->postJson("/api/v1/assets/{$asset->id}/meter-readings", array_merge(['reading' => $reading], $extra));
    }

    private function ppmsOf(PpmPlan $plan)
    {
        return WorkOrder::query()->where('ppm_plan_id', $plan->id)->orderBy('id')->get();
    }

    private function schedule(PpmPlan $plan, Asset $asset): AssetPpmSchedule
    {
        return AssetPpmSchedule::query()->where('ppm_plan_id', $plan->id)->where('asset_id', $asset->id)->sole();
    }

    private function finish(WorkOrder $workOrder): void
    {
        $workOrder->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now(), 'closed_at' => now()]);
    }

    public function test_hours_count_per_machine_from_when_the_ppm_was_last_done(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['hours_interval' => 500]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));

        $this->assertNull($plan->fresh()->next_due);
        $this->read($machine, 1000)->assertCreated();
        $this->assertSame([1000.0, 1500.0], [$this->schedule($plan, $machine)->last_done_hours, $this->schedule($plan, $machine)->due_hours]);

        $this->read($machine, 1499.5)->assertCreated();
        $this->assertCount(0, $this->ppmsOf($plan));

        $this->read($machine, 1500)->assertCreated();
        $ppm = $this->ppmsOf($plan)->sole();
        $this->assertSame([WorkOrderTypeEnum::PPM, $machine->id, '2026-12-13'], [(int) $ppm->work_order_type, (int) $ppm->asset_id, $ppm->ppm_due_date->toDateString()]);
        $this->assertStringContainsString('due at 1500 h', $ppm->description);

        // One open work order per plan and machine.
        $this->read($machine, 1600)->assertCreated();
        $this->assertCount(1, $this->ppmsOf($plan));

        // Finishing with a reading starts the next count from it.
        $this->read($machine, 1610, ['work_order_id' => $ppm->id])->assertCreated()->assertJsonPath('data.source', MeterReadingSourceEnum::PPM_FINISH);
        $this->finish($ppm);
        $row = $this->schedule($plan, $machine);
        $this->assertSame([1610.0, 2110.0, '2026-12-13'], [$row->last_done_hours, $row->due_hours, $row->last_done_at->toDateString()]);
        $log = DB::table('system_logs')->where('action', SystemLogAction::PPM_MACHINE_COUNT_RESTARTED)->sole();
        $this->assertTrue(json_decode($log->metadata, true)['reading_given_at_finish']);
    }

    public function test_a_number_already_taken_is_skipped_and_the_ppm_is_still_created(): void
    {
        // Cleanup of Dec 23 (P1-26): a number set by hand or imported clashes with the counter's
        // next one. As the classic generator, the machine PPM takes a fresh number and is created.
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['hours_interval' => 500]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));
        $this->read($machine, 1000)->assertCreated();

        WorkOrder::factory()->create(['site_id' => $site->id, 'wo_number' => 'WO-2026-001']);
        DB::table('number_sequences')->updateOrInsert(['key' => 'work_orders:2026'], ['last_value' => 0, 'created_at' => now(), 'updated_at' => now()]);

        $this->read($machine, 1500)->assertCreated();
        $ppm = $this->ppmsOf($plan)->sole();
        $this->assertSame('WO-2026-002', $ppm->wo_number);
        $this->assertSame(1, WorkOrder::query()->where('wo_number', 'WO-2026-001')->count());
    }

    public function test_whichever_comes_first_the_calendar_limit_creates_it_in_the_daily_run(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['hours_interval' => 500, 'calendar_every' => 1, 'start_date' => '2026-10-01']);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $this->read($machine, 100)->assertCreated();

        // Started 1 Oct: due 1 Nov by date, already past; the reading's check creates it.
        $ppm = $this->ppmsOf($plan)->sole();
        $this->assertStringContainsString('due 2026-11-01', $ppm->description);
        $this->finish($ppm);
        $this->assertSame('2027-01-13', $this->schedule($plan, $machine)->due_date->toDateString());

        Carbon::setTestNow('2027-01-13 01:15:00');
        $this->artisan('ppm:generate-running-hours')->assertSuccessful();
        $this->assertCount(2, $this->ppmsOf($plan));
    }

    public function test_calendar_limits_cover_every_n_units_and_the_classic_generator_is_untouched(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $sixMonths = $this->plan($site, [$machine], ['calendar_every' => 6, 'frequency' => FrequencyEnum::MONTHLY, 'start_date' => '2026-12-01']);
        $threeDays = $this->plan($site, [$machine], ['calendar_every' => 3, 'frequency' => FrequencyEnum::DAILY, 'start_date' => '2026-12-01']);
        $classic = $this->plan($site, [$machine], ['frequency' => FrequencyEnum::MONTHLY, 'next_due' => '2026-12-13']);
        // Phase 1 (P1-34, CLS-08): the classic generator skips an asset with no checklist tasks.
        $checklist = \App\Models\Checklist::query()->create([
            'site_id' => $site->id,
            'asset_id' => $machine->id,
            'name' => ['en' => 'Seamer checks', 'ar' => 'Seamer checks'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $checklist->sites()->syncWithoutDetaching([$site->id]);
        \App\Models\MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Check the seaming roll'],
            'required' => true,
            'order' => 1,
        ]);
        $classic->checklists()->attach($checklist->id);
        $this->makeUser(UserRoleEnum::SUPERVISOR, $site); // work orders need a creator

        $this->artisan('ppm:generate-running-hours')->assertSuccessful();
        $this->assertSame('2027-06-01', $this->schedule($sixMonths, $machine)->due_date->toDateString());
        $this->assertCount(1, $this->ppmsOf($threeDays)); // due 4 Dec, so created now
        $this->assertCount(0, $this->ppmsOf($classic));
        $this->assertNull($sixMonths->fresh()->next_due);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();
        $this->assertCount(1, $this->ppmsOf($classic));
        $this->assertCount(1, $this->ppmsOf($threeDays));
        $this->assertCount(0, $this->ppmsOf($sixMonths));
    }

    /** CC-1 / IC-4: a machine PPM has its whole due day, or the plan's days counting it. */
    public function test_a_machine_ppm_is_not_overdue_on_the_day_it_is_made(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $plain = $this->plan($site, [$machine], ['hours_interval' => 500]);
        $days = $this->plan($site, [$machine], ['hours_interval' => 500, 'assign_due_days' => 5]);

        $this->read($machine, 1000)->assertCreated();
        $this->read($machine, 1500)->assertCreated();

        $order = WorkOrder::query()->where('ppm_plan_id', $plain->id)->sole();
        $this->assertSame('2026-12-14 00:01:00', $order->target_resolution_at->toDateTimeString());
        $this->assertNull($order->assignment_expires_at);
        $withDays = WorkOrder::query()->where('ppm_plan_id', $days->id)->sole();
        $this->assertSame('2026-12-18 00:01:00', $withDays->target_resolution_at->toDateTimeString());

        $this->assertSame(0, WorkOrder::query()->pastPpmDeadline()->count());
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->assertSame([$order->id], WorkOrder::query()->pastPpmDeadline()->pluck('id')->all());
    }

    /** Trial merge of v2 (CC-23): hold time moves a machine PPM's deadline as it does a classic one. */
    public function test_hold_time_moves_a_machine_ppms_deadline(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $plain = $this->plan($site, [$machine], ['hours_interval' => 500]);
        $days = $this->plan($site, [$machine], ['hours_interval' => 500, 'assign_due_days' => 5]);
        $this->read($machine, 1000)->assertCreated();
        $this->read($machine, 1500)->assertCreated();
        $order = WorkOrder::query()->where('ppm_plan_id', $plain->id)->sole();
        $withDays = WorkOrder::query()->where('ppm_plan_id', $days->id)->sole();

        // Two days on hold, as PpmHoldService adds them.
        WorkOrder::query()->whereKey([$order->id, $withDays->id])->update(['ppm_due_shift_minutes' => 2 * 24 * 60]);
        $order->refresh();
        $withDays->refresh();

        $this->assertSame('2026-12-16 00:01:00', $order->ppmEffectiveDueAt()->toDateTimeString());
        $this->assertSame('2026-12-20 00:01:00', $withDays->ppmEffectiveDueAt()->toDateTimeString());
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->assertSame(0, WorkOrder::query()->pastPpmDeadline()->count());
        Carbon::setTestNow('2026-12-16 10:00:00');
        $this->assertSame([$order->id], WorkOrder::query()->pastPpmDeadline()->pluck('id')->all());
    }

    /** IC-4: the most days follow the calendar limit; running hours alone may allow up to a year. */
    public function test_the_days_of_a_machine_plan_fit_its_own_schedule(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $hours = $this->plan($site, [$machine], ['hours_interval' => 3000, 'start_date' => '2026-12-01']);
        $both = $this->plan($site, [$machine], ['hours_interval' => 3000, 'calendar_every' => 6, 'start_date' => '2026-12-01']);
        $url = fn (PpmPlan $plan) => "/api/v1/ppm-plans/{$plan->id}";

        $this->putJson($url($hours), ['assign_due_days' => 365])->assertOk();
        $this->putJson($url($hours), ['assign_due_days' => 366])->assertUnprocessable()->assertJsonValidationErrors('assign_due_days');
        $this->putJson($url($both), ['assign_due_days' => 180])->assertOk();
        $this->putJson($url($both), ['assign_due_days' => 181])->assertUnprocessable()->assertJsonValidationErrors('assign_due_days');

        // A shorter calendar limit sent alone is checked against the 180 days the plan has.
        $this->putJson($url($both), ['calendar_every' => 1])->assertUnprocessable()->assertJsonValidationErrors('assign_due_days');
        $this->putJson($url($both), ['calendar_every' => 7])->assertOk();
    }

    public function test_a_unit_on_a_plan_runs_on_its_machines_counter(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);
        $plan = $this->plan($site, [$unit], ['hours_interval' => 120]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));

        $this->read($unit, 50)->assertCreated();
        $this->assertSame($machine->id, (int) DB::table('asset_meter_readings')->value('asset_id'));
        $this->read($machine, 170)->assertCreated();
        $this->assertSame($unit->id, (int) $this->ppmsOf($plan)->sole()->asset_id);

        $this->getJson("/api/v1/assets/{$unit->id}/meter-readings")->assertOk()
            ->assertJsonPath('data.machine.id', $machine->id)
            ->assertJsonPath('data.current_hours', 170)
            ->assertJsonPath('data.plans.0.trigger', 'Running hours')
            ->assertJsonPath('data.plans.0.due_hours', 170)
            ->assertJsonPath('data.plans.0.open_work_order.status', WorkOrderStatusEnum::SUBMITTED);
    }

    public function test_the_counter_never_goes_down_unless_staff_record_a_replaced_meter(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['hours_interval' => 500]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));
        $this->read($machine, 1000)->assertCreated();
        $this->read($machine, 1200)->assertCreated();

        $this->read($machine, 900)->assertStatus(422)->assertJsonValidationErrors('reading');
        $this->read($machine, 5, ['meter_replaced' => true, 'note' => 'New HMI'])->assertForbidden();

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $this->read($machine, 5, ['meter_replaced' => true])->assertStatus(422)->assertJsonValidationErrors('note');
        $this->read($machine, 5, ['meter_replaced' => true, 'note' => 'New HMI'])->assertCreated()
            ->assertJsonPath('data.source', MeterReadingSourceEnum::METER_REPLACED);

        // 300 h were still to run before the change: they still are.
        $this->assertSame(305.0, $this->schedule($plan, $machine)->due_hours);
    }

    public function test_finishing_without_a_reading_uses_the_last_one_on_record(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['hours_interval' => 100]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));
        $this->read($machine, 0)->assertCreated();
        $this->read($machine, 130)->assertCreated();

        $this->finish($this->ppmsOf($plan)->sole());
        $this->assertSame(230.0, $this->schedule($plan, $machine)->due_hours);
        $log = DB::table('system_logs')->where('action', SystemLogAction::PPM_MACHINE_COUNT_RESTARTED)->sole();
        $this->assertFalse(json_decode($log->metadata, true)['reading_given_at_finish']);
    }

    public function test_a_reading_sent_by_the_phone_keeps_the_time_it_was_read(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $this->plan($site, [$machine], ['hours_interval' => 500]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));
        $this->read($machine, 1000, ['read_at' => '2026-12-13 08:30:00'])->assertCreated();

        // 07:00 UTC is 09:00 on the server (Cairo). Read as 07:00 it would be before the last one.
        $this->read($machine, 1100, ['read_at' => '2026-12-13T07:00:00.000Z'])->assertCreated();

        $last = DB::table('asset_meter_readings')->where('asset_id', $machine->id)->orderByDesc('id')->first();
        $this->assertSame('2026-12-13 09:00:00', $last->read_at);
    }

    public function test_the_technicians_list_says_which_ppms_ask_for_the_counter(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['hours_interval' => 100]);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        Sanctum::actingAs($technician);
        $this->read($machine, 0)->assertCreated();
        $this->read($machine, 130)->assertCreated();
        $ppm = $this->ppmsOf($plan)->sole();
        $ppm->update(['assigned_to' => $technician->id]);
        $corrective = WorkOrder::factory()->create([
            'site_id' => $site->id,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'ppm_plan_id' => null,
            'assigned_to' => $technician->id,
        ]);

        $rows = collect($this->getJson('/api/v1/work-orders/my-assigned')->assertOk()->json('data'))->keyBy('id');
        $this->assertSame(['id' => $plan->id, 'hours_interval' => 100], $rows[$ppm->id]['ppm_plan']);
        $this->assertNull($rows[$corrective->id]['ppm_plan']);
    }

    public function test_a_line_round_records_each_machine_on_its_own_and_access_is_checked(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $a = $this->makeMachine($site);
        $b = $this->makeMachine($site);
        $theirs = $this->makeMachine($other);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $this->read($b, 400)->assertCreated();

        $round = $this->postJson('/api/v1/meter-readings/round', ['readings' => [
            ['asset_id' => $a->id, 'reading' => 10],
            ['asset_id' => $b->id, 'reading' => 300],
            ['asset_id' => $theirs->id, 'reading' => 5],
        ]])->assertOk();
        $this->assertSame([true, false, false], collect($round->json('data'))->pluck('ok')->all());
        $this->getJson("/api/v1/assets/{$theirs->id}/meter-readings")->assertForbidden();

        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));
        $this->read($a, 20)->assertForbidden();
    }

    public function test_the_plan_endpoints_take_the_machine_schedule(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        // Phase 1: a plan has a department (P1-32) and a checklist that covers its asset (P1-34).
        $department = $this->makeDepartment($site);
        $checklist = \App\Models\Checklist::query()->create([
            'site_id' => $site->id,
            'asset_id' => $machine->id,
            'name' => ['en' => 'Seamer checks', 'ar' => 'Seamer checks'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $checklist->sites()->syncWithoutDetaching([$site->id]);

        $id = $this->postJson('/api/v1/ppm-plans', [
            'department_id' => $department->id,
            'checklist_ids' => [$checklist->id],
            'name' => ['en' => 'Seamer 3000 h', 'ar' => 'Seamer 3000 h'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'start_date' => '2026-12-01',
            'hours_interval' => 3000,
            'calendar_every' => 6,
            'asset_ids' => [$machine->id],
        ])->assertSuccessful()
            ->assertJsonPath('data.trigger', 'Whichever first')
            ->assertJsonPath('data.next_due', null)
            ->json('data.id');

        // The plan form sends its Start Date as next_due: on a machine-schedule plan it becomes the start date.
        $this->putJson("/api/v1/ppm-plans/{$id}", ['next_due' => '2026-11-15'])->assertSuccessful();
        $saved = PpmPlan::query()->findOrFail($id);
        $this->assertSame(['2026-11-15', null], [$saved->start_date->toDateString(), $saved->next_due]);

        $this->putJson("/api/v1/ppm-plans/{$id}", ['hours_interval' => null, 'calendar_every' => null])->assertSuccessful();
        $plan = PpmPlan::query()->findOrFail($id);
        $this->assertNull(\App\Services\Industrial\RunningHoursSchedule::triggerLabel($plan));
    }

    public function test_a_running_hours_schedule_needs_every_asset_to_be_industrial(): void
    {
        // Merge decision #12 (owner, Dec 22): running hours only when all the plan's assets are Industrial.
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $pump = $this->makeAsset($site, ['asset_domain' => \App\Enums\AssetDomainEnum::FACILITY]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $department = $this->makeDepartment($site);
        $checklistIds = [];
        foreach ([$machine, $pump] as $asset) {
            $checklist = \App\Models\Checklist::query()->create([
                'site_id' => $site->id,
                'asset_id' => $asset->id,
                'name' => ['en' => 'Checks '.$asset->id, 'ar' => 'Checks '.$asset->id],
                'frequency' => FrequencyEnum::MONTHLY,
            ]);
            $checklist->sites()->syncWithoutDetaching([$site->id]);
            $checklistIds[] = $checklist->id;
        }
        $body = [
            'name' => ['en' => 'Mixed 500 h', 'ar' => 'Mixed 500 h'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'start_date' => '2026-12-01',
            'department_id' => $department->id,
            'checklist_ids' => $checklistIds,
            'hours_interval' => 500,
            'asset_ids' => [$machine->id, $pump->id],
        ];

        $this->postJson('/api/v1/ppm-plans', $body)->assertStatus(422)->assertJsonValidationErrors('hours_interval');

        // The same plan on dates alone is fine.
        unset($body['hours_interval']);
        $this->postJson('/api/v1/ppm-plans', $body)->assertSuccessful();
    }

    public function test_a_machine_schedule_plan_needs_a_checklist(): void
    {
        // Owner decision (Dec 22, "لازم التشيك ليست يبقى اجباري").
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $department = $this->makeDepartment($site);
        $body = [
            'department_id' => $department->id,
            'name' => ['en' => 'Seamer 500 h', 'ar' => 'Seamer 500 h'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
            'start_date' => '2026-12-01',
            'hours_interval' => 500,
        ];

        $this->postJson('/api/v1/ppm-plans', $body)->assertStatus(422)->assertJsonValidationErrors('checklist_ids');
        $this->postJson('/api/v1/ppm-plans', array_merge($body, ['calendar_every' => 1, 'hours_interval' => null, 'checklist_ids' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('checklist_ids');

        // A classic plan keeps Phase 1's rules: no checklist and no asset is still allowed.
        unset($body['hours_interval']);
        $this->postJson('/api/v1/ppm-plans', $body)->assertSuccessful();

        $checklist = $this->makeChecklist($site, $machine);
        $id = $this->postJson('/api/v1/ppm-plans', array_merge($body, [
            'hours_interval' => 500, 'checklist_ids' => [$checklist->id], 'asset_ids' => [$machine->id],
        ]))->assertSuccessful()->json('data.id');

        // Taking the checklist off is refused (Phase 1's asset rule says so first here); other edits go through.
        $this->putJson("/api/v1/ppm-plans/{$id}", ['checklist_ids' => []])->assertStatus(422);
        $noAssets = $this->postJson('/api/v1/ppm-plans', array_merge($body, [
            'hours_interval' => 500, 'checklist_ids' => [$checklist->id],
        ]))->assertSuccessful()->json('data.id');
        $this->putJson("/api/v1/ppm-plans/{$noAssets}", ['checklist_ids' => []])->assertStatus(422)->assertJsonValidationErrors('checklist_ids');
        $this->putJson("/api/v1/ppm-plans/{$id}", ['name' => ['en' => 'Seamer 600 h', 'ar' => 'Seamer 600 h']])->assertSuccessful();
        $this->assertSame([$checklist->id], PpmPlan::query()->findOrFail($id)->checklists()->pluck('ppm_checklists.id')->all());
    }

    public function test_turning_a_classic_plan_into_a_machine_schedule_needs_a_checklist(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));

        $this->putJson("/api/v1/ppm-plans/{$plan->id}", ['hours_interval' => 500])->assertStatus(422)->assertJsonValidationErrors('checklist_ids');
        $this->assertNull($plan->fresh()->hours_interval);

        $checklist = $this->makeChecklist($site, $machine);
        $this->putJson("/api/v1/ppm-plans/{$plan->id}", ['hours_interval' => 500, 'checklist_ids' => [$checklist->id]])->assertSuccessful();
        $this->assertSame(500, $plan->fresh()->hours_interval);
    }

    public function test_a_machine_that_no_checklist_covers_gets_no_work_order(): void
    {
        // Older plans saved before the rule: no work order without steps, as the classic generator.
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $covered = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine, $covered], ['calendar_every' => 3, 'frequency' => FrequencyEnum::DAILY, 'start_date' => '2026-12-01'], false);
        $plan->checklists()->attach($this->makeChecklist($site, $covered)->id);
        $this->makeUser(UserRoleEnum::SUPERVISOR, $site);
        \Illuminate\Support\Facades\Log::spy();

        $this->artisan('ppm:generate-running-hours')->assertSuccessful();

        $this->assertSame([$covered->id], $this->ppmsOf($plan)->pluck('asset_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(1, $this->ppmsOf($plan)->sole()->maintenanceTasks()->count());
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->withArgs(
            fn ($message, $context = []) => $message === 'ppm.running_hours.skipped'
                && $context['asset_id'] === $machine->id && $context['reason'] === 'no_checklist_tasks'
        )->once();
    }

    public function test_a_site_that_is_not_working_gets_no_machine_ppm_until_it_is(): void
    {
        // The classic generator's rule (P1-27, DB-04): only Active and Under maintenance sites get
        // PPM work orders. The count goes on meanwhile, so what is due comes with the first run after.
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $hours = $this->plan($site, [$machine], ['hours_interval' => 500]);
        $calendar = $this->plan($site, [$machine], ['calendar_every' => 3, 'frequency' => FrequencyEnum::DAILY, 'start_date' => '2026-12-01']);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));

        foreach ([SiteStatusEnum::PENDING_ONBOARDING, SiteStatusEnum::INACTIVE] as $i => $status) {
            $site->update(['status' => $status]);
            $this->read($machine, 1000 + $i * 600)->assertCreated();
            $this->artisan('ppm:generate-running-hours')->assertSuccessful();
            $this->assertCount(0, $this->ppmsOf($hours));
            $this->assertCount(0, $this->ppmsOf($calendar));
        }
        $this->assertSame(1500.0, $this->schedule($hours, $machine)->due_hours);

        $site->update(['status' => SiteStatusEnum::UNDER_MAINTENANCE]);
        $this->artisan('ppm:generate-running-hours')->assertSuccessful();
        $this->assertCount(1, $this->ppmsOf($hours));
        $this->assertCount(1, $this->ppmsOf($calendar));
    }

    public function test_an_archived_site_gets_no_machine_ppm(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['calendar_every' => 3, 'frequency' => FrequencyEnum::DAILY, 'start_date' => '2026-12-01']);
        $site->forceFill(['archived_at' => now()])->save();

        $this->artisan('ppm:generate-running-hours')->assertSuccessful();

        $this->assertCount(0, $this->ppmsOf($plan));
    }

    public function test_a_machine_ppm_starts_its_history_and_the_system_log_as_a_classic_one(): void
    {
        // Question b of the hand-off of Dec 23.
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $plan = $this->plan($site, [$machine], ['calendar_every' => 3, 'frequency' => FrequencyEnum::DAILY, 'start_date' => '2026-12-01']);

        $this->artisan('ppm:generate-running-hours')->assertSuccessful();

        $ppm = $this->ppmsOf($plan)->sole();
        $row = $ppm->statusHistory()->sole();
        $this->assertSame([WorkOrderStatusEnum::SUBMITTED, User::systemAccountId()], [(int) $row->status, (int) $row->changed_by]);
        $this->assertSame('Scheduled PPM work order created', $row->comments);
        $log = DB::table('system_logs')->where('action', SystemLogAction::WORK_ORDER_CREATED)->sole();
        $this->assertSame([$ppm->id, 'ppm', $plan->id], [(int) $log->subject_id, json_decode($log->metadata, true)['stream'], json_decode($log->metadata, true)['ppm_plan_id']]);
    }
}
