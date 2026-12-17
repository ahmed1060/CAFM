<?php

namespace Tests\Feature\Database;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PermissionEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Requests\Dashboard\Assets\StoreAssetRequest;
use App\Http\Requests\Dashboard\Users\StoreUserRequest;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\ChecklistTaskGroup;
use App\Models\Company;
use App\Models\MaintenanceTask;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\PpmPlanService;
use App\Support\PpmSchedule;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

/**
 * P1-28: remaining data-integrity items (DB-05, DB-07, DB-08, DB-09).
 */
class DataIntegrityTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- DB-05: deleted records free their email, employee ID and serial number ----

    public function test_a_deleted_users_email_and_employee_id_can_be_used_again(): void
    {
        $old = User::factory()->create(['email' => 'reuse@example.com', 'employee_id' => 'EMP-777']);
        $old->delete();

        $rules = (new StoreUserRequest())->rules();
        $this->assertTrue(Validator::make(['email' => 'reuse@example.com'], ['email' => $rules['email']])->passes());

        $new = User::factory()->create(['email' => 'reuse@example.com', 'employee_id' => 'EMP-777']);
        $this->assertNotSame($old->id, $new->id);
        $this->assertSame('reuse@example.com', User::withTrashed()->findOrFail($old->id)->email);

        // A second live user still can't take it.
        $this->assertFalse(Validator::make(['email' => 'reuse@example.com'], ['email' => $rules['email']])->passes());
        $this->expectException(UniqueConstraintViolationException::class);
        User::factory()->create(['email' => 'reuse@example.com']);
    }

    public function test_a_deleted_assets_serial_number_can_be_used_again(): void
    {
        $site = $this->makeSite();
        $old = Asset::query()->create(['serial_number' => 'SN-1', 'name' => ['en' => 'Pump'], 'site_id' => $site->id, 'status' => 1]);
        $old->delete();

        $rules = (new StoreAssetRequest())->rules();
        $this->assertTrue(Validator::make(['serial_number' => 'SN-1'], ['serial_number' => $rules['serial_number']])->passes());

        Asset::query()->create(['serial_number' => 'SN-1', 'name' => ['en' => 'Pump 2'], 'site_id' => $site->id, 'status' => 1]);

        $this->assertFalse(Validator::make(['serial_number' => 'SN-1'], ['serial_number' => $rules['serial_number']])->passes());
        $this->expectException(UniqueConstraintViolationException::class);
        Asset::query()->create(['serial_number' => 'SN-1', 'name' => ['en' => 'Pump 3'], 'site_id' => $site->id, 'status' => 1]);
    }

    public function test_site_codes_stay_unique_even_against_deleted_sites(): void
    {
        $first = $this->makeSite('Harbor');
        $first->delete();
        $second = $this->makeSite('Harbor');

        $this->assertNotSame($first->site_code, $second->site_code);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('sites')->where('id', $second->id)->update(['site_code' => $first->site_code]);
    }

    // ---- DB-08: due dates don't drift ----

    public function test_monthly_dates_keep_the_start_day(): void
    {
        $start = Carbon::parse('2026-01-31');

        $this->assertSame('2026-02-28', PpmSchedule::step($start, FrequencyEnum::MONTHLY, 1)->toDateString());
        $this->assertSame('2026-03-31', PpmSchedule::step($start, FrequencyEnum::MONTHLY, 2)->toDateString());
        $this->assertSame('2026-04-30', PpmSchedule::step($start, FrequencyEnum::QUARTERLY, 1)->toDateString());
        $this->assertSame('2029-02-28', PpmSchedule::step(Carbon::parse('2028-02-29'), FrequencyEnum::YEARLY, 1)->toDateString());
        $this->assertSame('2032-02-29', PpmSchedule::step(Carbon::parse('2028-02-29'), FrequencyEnum::YEARLY, 4)->toDateString());

        Carbon::setTestNow(Carbon::parse('2026-03-05'));
        $this->assertSame('2026-03-31', app(PpmPlanService::class)->calculateNextDueFromStartDate('2026-01-31', FrequencyEnum::MONTHLY));
    }

    public function test_generator_moves_a_month_end_plan_back_to_the_31st(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-28 09:00:00'));
        $site = $this->makeSite();
        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-3101',
            'name' => ['en' => 'Month end'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'start_date' => '2026-01-31',
            'next_due' => '2026-02-28',
            'site_id' => $site->id,
        ]);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $this->assertSame('2026-03-31', Carbon::parse($plan->fresh()->next_due)->toDateString());
    }

    // ---- DB-09: an empty list really clears ----

    public function test_sending_empty_lists_clears_a_plans_checklists_and_assets(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->makeSite();
        $this->actingAsAdmin($site)->givePermissionTo(PermissionEnum::PPM_CREATE_PLAN);

        $plan = $this->makePlan($site);
        $checklist = Checklist::query()->create(['name' => ['en' => 'List'], 'frequency' => FrequencyEnum::MONTHLY]);
        $asset = Asset::query()->create(['serial_number' => 'SN-9', 'name' => ['en' => 'Fan'], 'site_id' => $site->id, 'status' => 1]);
        $plan->checklists()->attach($checklist->id);
        $plan->assets()->attach($asset->id);

        $this->putJson('/api/v1/ppm-plans/'.$plan->id, ['checklist_ids' => [], 'asset_ids' => []])->assertOk();

        $this->assertSame(0, $plan->checklists()->count());
        $this->assertSame(0, $plan->assets()->count());
    }

    // ---- DB-07: work orders keep their task list ----

    public function test_a_work_order_keeps_its_tasks_after_the_checklist_changes(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->makeSite();
        $admin = $this->actingAsAdmin($site);
        $plan = $this->makePlan($site);

        $checklist = Checklist::query()->create(['name' => ['en' => 'List'], 'frequency' => FrequencyEnum::MONTHLY]);
        $group = ChecklistTaskGroup::query()->create(['name' => ['en' => 'Safety', 'ar' => 'سلامة'], 'order' => 1]);
        $task = MaintenanceTask::query()->create([
            'checklist_id' => $checklist->id,
            'task_group_id' => $group->id,
            'name' => ['en' => 'Check valves', 'ar' => 'فحص'],
            'description' => 'Look for leaks',
            'required' => true,
            'order' => 1,
        ]);

        $wo = WorkOrder::query()->create([
            'site_id' => $site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $admin->id,
            'wo_number' => 'WO-'.Str::random(8),
        ]);
        $wo->maintenanceTasks()->attach($task->id, ['completed' => false]);

        // The checklist is edited afterwards: renamed, made optional, then removed with its group.
        $task->update(['name' => ['en' => 'Renamed', 'ar' => 'جديد'], 'required' => false, 'description' => 'Changed']);
        $task->delete();
        $group->delete();

        $response = $this->getJson('/api/v1/open-ppms/'.$wo->id)->assertOk();

        $this->assertCount(1, $response->json('data.task_groups'));
        $this->assertEqualsCanonicalizing(['en' => 'Safety', 'ar' => 'سلامة'], $response->json('data.task_groups.0.name'));
        $shown = $response->json('data.task_groups.0.maintenance_tasks.0');
        $this->assertSame($task->id, $shown['id']);
        $this->assertEqualsCanonicalizing(['en' => 'Check valves', 'ar' => 'فحص'], $shown['name']);
        $this->assertSame('Look for leaks', $shown['description']);
        $this->assertTrue($shown['required']);

        // The removed task can still be ticked on this order, but not added to another one.
        $this->putJson('/api/v1/work-orders/'.$wo->id.'/tasks/'.$task->id, [])->assertOk();
        $this->assertTrue((bool) $wo->maintenanceTasks()->whereKey($task->id)->firstOrFail()->pivot->completed);

        $other = $wo->replicate()->fill(['wo_number' => 'WO-'.Str::random(8)]);
        $other->save();
        $this->putJson('/api/v1/work-orders/'.$other->id.'/tasks/'.$task->id, [])->assertNotFound();
        $this->assertSame(0, $other->maintenanceTasks()->count());
    }

    // ---- helpers ----

    private function makeSite(string $name = 'Site'): Site
    {
        $company = Company::query()->firstOrCreate(['name' => 'Integrity Co'], ['type' => CompanyTypeEnum::CORPORATION]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function makePlan(Site $site): PpmPlan
    {
        return PpmPlan::query()->create([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
        ]);
    }

    private function actingAsAdmin(Site $site): User
    {
        $admin = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
        $this->putInMaintenance($site, $admin);
        Sanctum::actingAs($admin);

        return $admin;
    }
}
