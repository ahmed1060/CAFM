<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\PpmPlanService;
use App\Services\WorkOrderService;
use App\Support\NumberSequence;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-26 (BE-05, PERF-04): numbers come from a locked counter, the PPM generator
 * never loses an order or skips a cycle, generated orders are created by the
 * hidden System account, and PPM plans record who created and edited them.
 */
class SafeNumberingAndPpmGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-05-12 09:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_counter_starts_from_the_highest_number_in_use_and_never_repeats(): void
    {
        $this->assertSame(6, NumberSequence::next('test:series', fn (): int => 5));
        $this->assertSame(7, NumberSequence::next('test:series', fn (): int => 5));

        // Without catch-up the floor is read only once, when the counter is made.
        $this->assertSame(8, NumberSequence::next('test:series', fn (): int => 40));

        // After a clash the caller asks to catch up, and the counter jumps past it.
        $this->assertSame(41, NumberSequence::next('test:series', fn (): int => 40, true));
    }

    public function test_work_order_numbers_continue_from_numbers_already_used(): void
    {
        $fixture = $this->createDuePlanFixture(assetCount: 1);
        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $first = WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->firstOrFail();
        $first->update(['wo_number' => 'WO-2026-041']);
        DB::table('number_sequences')->delete();

        $this->assertSame('WO-2026-042', WorkOrder::generateNextWoNumber());
        $this->assertSame('WO-2026-043', WorkOrder::generateNextWoNumber());
    }

    public function test_generator_retries_a_number_clash_and_creates_every_order(): void
    {
        $fixture = $this->createDuePlanFixture(assetCount: 2);

        // A number that is already taken but that the counter does not know about,
        // for example one set by hand or imported.
        DB::table('number_sequences')->insert([
            'key' => 'work_orders:2026',
            'last_value' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->createLooseWorkOrder($fixture, 'WO-2026-001');

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $numbers = WorkOrder::query()
            ->where('ppm_plan_id', $fixture['plan']->id)
            ->orderBy('id')
            ->pluck('wo_number')
            ->all();

        $this->assertCount(2, $numbers);
        $this->assertNotContains('WO-2026-001', $numbers);
        $this->assertSame($numbers, array_values(array_unique($numbers)));
        $this->assertSame('2026-06-12', Carbon::parse($fixture['plan']->refresh()->next_due)->toDateString());
    }

    public function test_generator_keeps_next_due_when_an_order_cannot_be_created(): void
    {
        $fixture = $this->createDuePlanFixture(assetCount: 1);

        $this->partialMock(WorkOrderService::class, function ($mock): void {
            $mock->shouldReceive('createPpm')->andThrow(new \RuntimeException('database went away'));
        });

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $this->assertSame(0, WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->count());
        $this->assertSame(
            $fixture['due_date'],
            Carbon::parse($fixture['plan']->refresh()->next_due)->toDateString(),
            'next_due must stay so the next run tries this cycle again'
        );
    }

    public function test_generator_skips_a_cycle_that_already_has_an_order_and_moves_on(): void
    {
        $fixture = $this->createDuePlanFixture(assetCount: 1);
        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        // Put the plan back on the same cycle; the order for it already exists.
        $fixture['plan']->update(['next_due' => $fixture['due_date']]);
        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $this->assertSame(1, WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->count());
        $this->assertSame('2026-06-12', Carbon::parse($fixture['plan']->refresh()->next_due)->toDateString());
    }

    public function test_generated_orders_are_created_by_the_system_account_with_history_and_log(): void
    {
        $someone = User::factory()->create(); // the first user row must not be used
        $fixture = $this->createDuePlanFixture(assetCount: 1);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $order = WorkOrder::query()->where('ppm_plan_id', $fixture['plan']->id)->firstOrFail();
        $system = User::query()->findOrFail($order->created_by);

        $this->assertNotSame($someone->id, $system->id);
        $this->assertTrue($system->is_system);
        $this->assertSame(UserStatusEnum::INACTIVE, (int) $system->status);
        $this->assertSame(User::systemAccountId(), $system->id, 'one System account is reused');
        $this->assertSame(1, User::query()->where('is_system', true)->count());

        $this->assertDatabaseHas('work_order_status_history', [
            'work_order_id' => $order->id,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'changed_by' => $system->id,
        ]);
        $this->assertDatabaseHas('system_logs', [
            'subject_type' => $order->getMorphClass(),
            'subject_id' => $order->id,
            'action' => 'work_order_created',
        ]);

        // The generator moves next_due itself and is never recorded as the plan's editor.
        $this->assertNull($fixture['plan']->refresh()->updated_by);
    }

    public function test_system_account_cannot_sign_in_and_is_hidden_from_user_screens(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $system = User::query()->findOrFail(User::systemAccountId());

        // Even with a known password and an active status it is refused.
        $system->forceFill(['password' => Hash::make('Known-password-1'), 'status' => UserStatusEnum::ACTIVE])->save();
        $this->postJson('/api/v1/auth/login', ['email' => $system->email, 'password' => 'Known-password-1'])
            ->assertUnprocessable();

        $admin = User::factory()->create();
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);
        $technician = User::factory()->create();
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        Sanctum::actingAs($admin);

        $ids = collect($this->getJson('/api/v1/users?per_page=100')->assertOk()->json('data'))->pluck('id')->all();
        $this->assertContains($technician->id, $ids);
        $this->assertNotContains($system->id, $ids);

        $this->getJson("/api/v1/users/{$system->id}")->assertNotFound();
        $this->deleteJson("/api/v1/users/{$system->id}")->assertNotFound();
        $this->patchJson("/api/v1/users/{$system->id}/status", ['status' => UserStatusEnum::ACTIVE])->assertNotFound();
        $this->assertNotNull($system->refresh());
    }

    public function test_ppm_plan_records_who_created_it_and_who_last_edited_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createDuePlanFixture(assetCount: 1);
        $creator = User::factory()->create(['first_name' => 'Mona', 'last_name' => 'Creator']);
        $editor = User::factory()->create(['first_name' => 'Omar', 'last_name' => 'Editor']);
        $service = app(PpmPlanService::class);

        $this->actingAs($creator);
        $plan = $service->create([
            'name' => ['en' => 'Created plan', 'ar' => 'Created plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $fixture['site_id'],
            'next_due' => $fixture['due_date'],
        ]);
        $this->assertSame($creator->id, (int) $plan->created_by);
        $this->assertSame($creator->id, (int) $plan->updated_by);

        $this->actingAs($editor);
        $service->update($plan, ['name' => ['en' => 'Edited plan', 'ar' => 'Edited plan']]);
        $plan->refresh();
        $this->assertSame($creator->id, (int) $plan->created_by);
        $this->assertSame($editor->id, (int) $plan->updated_by);

        $admin = User::factory()->create();
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/ppm-plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('data.created_by.id', $creator->id)
            ->assertJsonPath('data.created_by.name', 'Mona Creator')
            ->assertJsonPath('data.updated_by.id', $editor->id)
            ->assertJsonPath('data.updated_by.name', 'Omar Editor');

        // Older plans have no record and come back empty.
        $this->getJson("/api/v1/ppm-plans/{$fixture['plan']->id}")
            ->assertOk()
            ->assertJsonPath('data.created_by', null)
            ->assertJsonPath('data.updated_by', null);
    }

    /**
     * @return array{plan: PpmPlan, assets: array<int, Asset>, site_id: int, building_id: int, floor_id: int, due_date: string}
     */
    private function createDuePlanFixture(int $assetCount): array
    {
        $now = now();
        $dueDate = now()->toDateString();

        $companyId = DB::table('companies')->insertGetId(['name' => 'Test Company', 'type' => 1, 'created_at' => $now, 'updated_at' => $now]);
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

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-1001',
            'name' => ['en' => 'Monthly Chiller Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'next_due' => $dueDate,
            'site_id' => $siteId,
        ]);

        $assets = [];
        for ($i = 1; $i <= $assetCount; $i++) {
            $assets[] = $asset = Asset::query()->create([
                'serial_number' => 'AST-100'.$i,
                'name' => ['en' => 'Chiller '.$i],
                'category_id' => $categoryId,
                'site_id' => $siteId,
                'status' => 1,
            ]);
            $plan->assets()->attach($asset->id);
        }

        $checklist = Checklist::query()->create([
            'category_id' => $categoryId,
            'name' => ['en' => 'Cooling Checklist'],
            'frequency' => FrequencyEnum::MONTHLY,
        ]);
        $plan->checklists()->attach($checklist->id);
        // P1-33/P1-34: the checklist is offered at the plan's site, so the orders get its tasks.
        $checklist->sites()->attach($siteId);
        MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'name' => ['en' => 'Inspect filters'],
            'required' => true,
            'order' => 1,
        ]);

        return [
            'plan' => $plan,
            'assets' => $assets,
            'site_id' => $siteId,
            'building_id' => $buildingId,
            'floor_id' => $floorId,
            'due_date' => $dueDate,
        ];
    }

    /** A corrective order holding a given number, outside the plan under test. */
    private function createLooseWorkOrder(array $fixture, string $number): void
    {
        $creator = User::factory()->create();

        DB::table('work_orders')->insert([
            'wo_number' => $number,
            'description' => 'Order with a number set by hand',
            'work_order_type' => \App\Enums\WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => $fixture['site_id'],
            'building_id' => $fixture['building_id'],
            'floor_id' => $fixture['floor_id'],
            'service_type' => 1,
            'priority' => 3,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $creator->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
