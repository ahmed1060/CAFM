<?php

namespace Tests\Feature;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GeneratePpmWorkOrdersCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Command runs successfully (no plans due = 0 created; no exception).
     */
    public function test_command_runs_successfully(): void
    {
        $this->artisan('ppm:generate-work-orders')
            ->assertSuccessful();
    }

    /**
     * Idempotency: duplicate (ppm_plan_id, ppm_due_date) is prevented by unique constraint.
     */
    public function test_ppm_cycle_unique_constraint_prevents_duplicates(): void
    {
        // One order per plan, asset and due date (uq_work_orders_ppm_asset_cycle).
        $fixture = $this->createDuePlanFixture();

        $row = fn (string $number): array => [
            'ppm_plan_id' => $fixture['plan']->id,
            'asset_id' => $fixture['asset']->id,
            'ppm_due_date' => $fixture['due_date'],
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'site_id' => $fixture['site_id'],
            'building_id' => $fixture['building_id'],
            'floor_id' => $fixture['floor_id'],
            'priority' => WorkOrderPriorityEnum::LOW,
            'description' => 'PPM test',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $fixture['user']->id,
            'wo_number' => $number,
        ];

        WorkOrder::query()->create($row('WO-2026-001'));

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        WorkOrder::query()->create($row('WO-2026-002'));
    }

    public function test_command_creates_ppm_work_order_with_plan_maintenance_tasks(): void
    {
        $fixture = $this->createDuePlanFixture();

        $this->artisan('ppm:generate-work-orders')
            ->assertSuccessful();

        $workOrder = WorkOrder::query()
            ->where('ppm_plan_id', $fixture['plan']->id)
            ->where('asset_id', $fixture['asset']->id)
            ->whereDate('ppm_due_date', $fixture['due_date'])
            ->first();

        $this->assertNotNull($workOrder);

        $taskRows = DB::table('work_order_maintenance_tasks')
            ->where('work_order_id', $workOrder->id)
            ->orderBy('maintenance_task_id')
            ->get();

        $this->assertCount(2, $taskRows);
        $this->assertSame($fixture['task_ids'], $taskRows->pluck('maintenance_task_id')->all());

        foreach ($taskRows as $taskRow) {
            $this->assertFalse((bool) $taskRow->completed);
            $this->assertNull($taskRow->completed_at);
            $this->assertNull($taskRow->completed_by);
            $this->assertNull($taskRow->notes);
        }
    }

    public function test_command_backfills_missing_tasks_on_existing_ppm_work_order_without_resetting_progress(): void
    {
        $fixture = $this->createDuePlanFixture();

        $workOrder = WorkOrder::query()->create([
            'ppm_plan_id' => $fixture['plan']->id,
            'ppm_due_date' => $fixture['due_date'],
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'site_id' => $fixture['site_id'],
            'building_id' => $fixture['building_id'],
            'floor_id' => $fixture['floor_id'],
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Existing PPM work order',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $fixture['user']->id,
            'asset_id' => $fixture['asset']->id,
            'wo_number' => 'WO-2026-050',
        ]);

        $completedAt = now()->subHour();

        $workOrder->maintenanceTasks()->attach($fixture['task_ids'][0], [
            'completed' => true,
            'completed_at' => $completedAt,
            'completed_by' => $fixture['user']->id,
            'notes' => 'Already completed',
        ]);

        $this->artisan('ppm:generate-work-orders')
            ->assertSuccessful();

        $taskRows = DB::table('work_order_maintenance_tasks')
            ->where('work_order_id', $workOrder->id)
            ->orderBy('maintenance_task_id')
            ->get()
            ->keyBy('maintenance_task_id');

        $this->assertCount(2, $taskRows);

        $existingTaskRow = $taskRows[$fixture['task_ids'][0]];
        $this->assertTrue((bool) $existingTaskRow->completed);
        $this->assertSame($fixture['user']->id, $existingTaskRow->completed_by);
        $this->assertSame('Already completed', $existingTaskRow->notes);
        $this->assertNotNull($existingTaskRow->completed_at);

        $newTaskRow = $taskRows[$fixture['task_ids'][1]];
        $this->assertFalse((bool) $newTaskRow->completed);
        $this->assertNull($newTaskRow->completed_at);
        $this->assertNull($newTaskRow->completed_by);
        $this->assertNull($newTaskRow->notes);
    }

    public function test_command_skips_stale_backlog_and_advances_next_due(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-08-26 01:00:00'));

        $fixture = $this->createDuePlanFixture('2026-07-16');

        $this->artisan('ppm:generate-work-orders', ['--max_backlog_days' => 7])
            ->assertSuccessful();

        $this->assertSame(
            0,
            WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->count(),
            'Stale backlog should not create work orders'
        );

        $fixture['plan']->refresh();
        $this->assertTrue(
            Carbon::parse($fixture['plan']->next_due)->gt(Carbon::parse('2026-08-26')),
            'next_due should advance past as-of date'
        );
    }

    public function test_command_always_advances_next_due_after_creating_work_orders(): void
    {
        $fixture = $this->createDuePlanFixture(); // due = today (2026-05-12)

        $this->artisan('ppm:generate-work-orders')
            ->assertSuccessful();

        $this->assertSame(
            1,
            WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->count()
        );

        $fixture['plan']->refresh();
        $this->assertSame('2026-06-12', Carbon::parse($fixture['plan']->next_due)->toDateString());
    }

    public function test_command_links_only_matching_checklist_tasks_per_asset(): void
    {
        $fixture = $this->createDuePlanFixtureWithMultipleChecklists();

        $this->artisan('ppm:generate-work-orders')
            ->assertSuccessful();

        $hvacWorkOrder = WorkOrder::query()
            ->where('ppm_plan_id', $fixture['plan']->id)
            ->where('asset_id', $fixture['hvac_asset']->id)
            ->first();

        $electricalWorkOrder = WorkOrder::query()
            ->where('ppm_plan_id', $fixture['plan']->id)
            ->where('asset_id', $fixture['electrical_asset']->id)
            ->first();

        $this->assertNotNull($hvacWorkOrder);
        $this->assertNotNull($electricalWorkOrder);

        $hvacTaskIds = DB::table('work_order_maintenance_tasks')
            ->where('work_order_id', $hvacWorkOrder->id)
            ->orderBy('maintenance_task_id')
            ->pluck('maintenance_task_id')
            ->all();

        $electricalTaskIds = DB::table('work_order_maintenance_tasks')
            ->where('work_order_id', $electricalWorkOrder->id)
            ->orderBy('maintenance_task_id')
            ->pluck('maintenance_task_id')
            ->all();

        $this->assertSame([$fixture['hvac_task_id']], $hvacTaskIds);
        $this->assertSame([$fixture['electrical_task_id']], $electricalTaskIds);
    }

    public function test_a_plan_without_days_gives_the_whole_due_day(): void
    {
        $fixture = $this->createDuePlanFixture();
        $fixture['plan']->update(['assign_due_days' => null]);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $workOrder = WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->firstOrFail();
        $this->assertNull($workOrder->assignment_expires_at);
        $this->assertSame(
            Carbon::parse($fixture['due_date'])->addDay()->startOfDay()->addMinute()->toDateTimeString(),
            $workOrder->target_resolution_at?->toDateTimeString()
        );
    }

    public function test_command_snapshots_assignment_expires_at_from_plan_assign_due_days(): void
    {
        $fixture = $this->createDuePlanFixture();
        $fixture['plan']->update(['assign_due_days' => 30]);

        $this->artisan('ppm:generate-work-orders')
            ->assertSuccessful();

        $workOrder = WorkOrder::query()
            ->where('ppm_plan_id', $fixture['plan']->id)
            ->where('asset_id', $fixture['asset']->id)
            ->first();

        $this->assertNotNull($workOrder);
        $this->assertSame($fixture['due_date'], $workOrder->ppm_due_date?->toDateString());
        $this->assertNotNull($workOrder->assignment_expires_at);
        $this->assertSame(
            Carbon::parse($fixture['due_date'])->addDays(30)->startOfDay()->addMinute()->toDateTimeString(),
            $workOrder->assignment_expires_at->toDateTimeString()
        );
        $this->assertSame(
            $workOrder->assignment_expires_at->toDateTimeString(),
            $workOrder->target_resolution_at?->toDateTimeString()
        );
    }

    /**
     * @return array{
     *   user: User,
     *   plan: PpmPlan,
     *   asset: Asset,
     *   task_ids: array<int, int>,
     *   site_id: int,
     *   building_id: int,
     *   floor_id: int,
     *   due_date: string
     * }
     */
    private function createDuePlanFixture(?string $nextDue = null): array
    {
        if (! Carbon::hasTestNow()) {
            Carbon::setTestNow(Carbon::parse('2026-05-12 09:00:00'));
        }

        $user = User::factory()->create();
        $now = now();
        $dueDate = $nextDue ?? now()->toDateString();

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'Test Company',
            'type' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $siteId = DB::table('sites')->insertGetId([
            'company_id' => $companyId,
            'name' => json_encode(['en' => 'Test Site'], JSON_THROW_ON_ERROR),
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $buildingId = DB::table('buildings')->insertGetId([
            'site_id' => $siteId,
            'name' => json_encode(['en' => 'Building A'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $floorId = DB::table('floors')->insertGetId([
            'building_id' => $buildingId,
            'name' => json_encode(['en' => 'Floor 1'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $categoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Cooling'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $asset = Asset::query()->create([
            'serial_number' => 'AST-1001',
            'name' => ['en' => 'Chiller'],
            'category_id' => $categoryId,
            'site_id' => $siteId,
            'status' => 1,
        ]);

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-1001',
            'name' => ['en' => 'Monthly Chiller Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => $dueDate,
            'site_id' => $siteId,
        ]);

        $plan->assets()->attach($asset->id);

        $checklist = Checklist::query()->create([
            'site_id' => $siteId,
            'category_id' => $categoryId,
            'name' => ['en' => 'Cooling Checklist'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);

        $plan->checklists()->attach($checklist->id);

        $taskOne = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Inspect filters'],
            'required' => true,
            'order' => 1,
        ]);

        $taskTwo = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Check pressure'],
            'required' => true,
            'order' => 2,
        ]);

        return [
            'user' => $user,
            'plan' => $plan,
            'asset' => $asset,
            'task_ids' => [$taskOne->id, $taskTwo->id],
            'site_id' => $siteId,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'due_date' => $dueDate,
        ];
    }

    /**
     * @return array{
     *   plan: PpmPlan,
     *   hvac_asset: Asset,
     *   electrical_asset: Asset,
     *   hvac_task_id: int,
     *   electrical_task_id: int,
     *   due_date: string
     * }
     */
    private function createDuePlanFixtureWithMultipleChecklists(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-05-12 09:00:00'));

        $now = now();
        $dueDate = now()->toDateString();

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'Test Company',
            'type' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $siteId = DB::table('sites')->insertGetId([
            'company_id' => $companyId,
            'name' => json_encode(['en' => 'Test Site'], JSON_THROW_ON_ERROR),
            'status' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $buildingId = DB::table('buildings')->insertGetId([
            'site_id' => $siteId,
            'name' => json_encode(['en' => 'Building A'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('floors')->insertGetId([
            'building_id' => $buildingId,
            'name' => json_encode(['en' => 'Floor 1'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $hvacCategoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'HVAC'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $electricalCategoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Electrical'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $hvacAsset = Asset::query()->create([
            'serial_number' => 'AST-HVAC-1',
            'name' => ['en' => 'Chiller'],
            'category_id' => $hvacCategoryId,
            'site_id' => $siteId,
            'status' => 1,
        ]);

        $electricalAsset = Asset::query()->create([
            'serial_number' => 'AST-ELEC-1',
            'name' => ['en' => 'Panel'],
            'category_id' => $electricalCategoryId,
            'site_id' => $siteId,
            'status' => 1,
        ]);

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-MULTI-1',
            'name' => ['en' => 'Multi Checklist Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => $dueDate,
            'site_id' => $siteId,
        ]);

        $plan->assets()->attach([$hvacAsset->id, $electricalAsset->id]);

        $hvacChecklist = Checklist::query()->create([
            'site_id' => $siteId,
            'category_id' => $hvacCategoryId,
            'name' => ['en' => 'HVAC Checklist'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);

        $electricalChecklist = Checklist::query()->create([
            'site_id' => $siteId,
            'category_id' => $electricalCategoryId,
            'name' => ['en' => 'Electrical Checklist'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);

        $plan->checklists()->attach([$hvacChecklist->id, $electricalChecklist->id]);

        $hvacTask = MaintenanceTask::query()->create([
            'checklist_id' => $hvacChecklist->id,
            'name' => ['en' => 'Inspect HVAC filters'],
            'required' => true,
            'order' => 1,
        ]);

        $electricalTask = MaintenanceTask::query()->create([
            'checklist_id' => $electricalChecklist->id,
            'name' => ['en' => 'Inspect electrical panel'],
            'required' => true,
            'order' => 1,
        ]);

        return [
            'plan' => $plan,
            'hvac_asset' => $hvacAsset,
            'electrical_asset' => $electricalAsset,
            'hvac_task_id' => $hvacTask->id,
            'electrical_task_id' => $electricalTask->id,
            'due_date' => $dueDate,
        ];
    }
}
