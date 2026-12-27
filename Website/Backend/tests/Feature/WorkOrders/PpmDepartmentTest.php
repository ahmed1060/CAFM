<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\CorrectiveWorkOrderCreated;
use App\Events\NotificationEvent;
use App\Imports\PpmPlanTemplateImport;
use App\Listeners\SendCorrectiveWorkOrderCreatedNotifications;
use App\Models\Asset;
use App\Models\Checklist;
use App\Models\Company;
use App\Models\Department;
use App\Models\DepartmentCategory;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Support\MaintenanceDepartment;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\CoversPlanAssets;
use Tests\TestCase;

/**
 * P1-32 (D3, D4, D5, FRM-16): PPM plans and their work orders belong to a department, and
 * company admins and supervisors work only inside their own departments.
 */
class PpmDepartmentTest extends TestCase
{
    use CoversPlanAssets;
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Department $maintenance;

    private Department $cleaning;

    private DepartmentCategory $deepClean;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-17 09:00:00');

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->maintenance = Department::query()->findOrFail(MaintenanceDepartment::id($this->company->id));
        $this->maintenance->sites()->syncWithoutDetaching([$this->site->id]);
        $this->cleaning = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'code' => 'CLN', 'active' => true, 'company_id' => $this->company->id]);
        $this->cleaning->sites()->syncWithoutDetaching([$this->site->id]);
        $this->deepClean = $this->cleaning->categories()->create(['name' => ['en' => 'Deep clean', 'ar' => 'تنظيف عميق'], 'active' => true, 'sort_order' => 1]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_generated_ppm_work_orders_take_the_plans_department_and_one_notice_goes_to_its_assigners(): void
    {
        Event::fake([NotificationEvent::class]);
        $cleaningSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->cleaning]);
        $maintenanceSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance]);

        $plan = $this->makePlan($this->cleaning, $this->deepClean->id, ['next_due' => now()->toDateString()]);
        foreach (['AST-1', 'AST-2'] as $serial) {
            $plan->assets()->attach($this->makeAsset($serial)->id);
        }
        $this->coverPlanAssets($plan);

        $this->artisan('ppm:generate-work-orders')->assertSuccessful();

        $orders = WorkOrder::query()->where('ppm_plan_id', $plan->id)->get();
        $this->assertCount(2, $orders);
        foreach ($orders as $order) {
            $this->assertSame($this->cleaning->id, (int) $order->department_id);
            $this->assertSame($this->deepClean->id, (int) $order->department_category_id);
        }

        // One notice for the site and department, not one per work order.
        Event::assertDispatchedTimes(NotificationEvent::class, 1);
        Event::assertDispatched(NotificationEvent::class, fn (NotificationEvent $event) => $event->receiver->is($cleaningSupervisor)
            && str_contains($event->content['en'], '2 new PPM work orders for Cleaning'));
        Event::assertNotDispatched(NotificationEvent::class, fn (NotificationEvent $event) => $event->receiver->is($maintenanceSupervisor));
    }

    public function test_a_plan_needs_an_active_department_that_its_site_offers(): void
    {
        // Supervisors create plans, and work inside their own departments like company admins (D4).
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->cleaning]);
        Sanctum::actingAs($supervisor);

        $other = Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]);
        $foreign = Department::query()->create(['name' => ['en' => 'Foreign', 'ar' => 'أخرى'], 'active' => true, 'company_id' => $other->id]);

        $this->postJson('/api/v1/ppm-plans', $this->planPayload())
            ->assertStatus(422)->assertJsonValidationErrors('department_id');
        $this->postJson('/api/v1/ppm-plans', $this->planPayload(['department_id' => $foreign->id]))
            ->assertStatus(422)->assertJsonValidationErrors('department_id');
        $this->postJson('/api/v1/ppm-plans', $this->planPayload(['department_id' => $this->maintenance->id]))
            ->assertStatus(422)->assertJsonValidationErrors('department_id');
        $maintenanceCategory = $this->maintenance->categories()->firstOrFail();
        $this->postJson('/api/v1/ppm-plans', $this->planPayload(['department_id' => $this->cleaning->id, 'department_category_id' => $maintenanceCategory->id]))
            ->assertStatus(422)->assertJsonValidationErrors('department_category_id');
        $this->assertSame(0, PpmPlan::query()->count());

        $this->postJson('/api/v1/ppm-plans', $this->planPayload(['department_id' => $this->cleaning->id, 'department_category_id' => $this->deepClean->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.department_id', $this->cleaning->id)
            ->assertJsonPath('data.department.code', 'CLN')
            ->assertJsonPath('data.department_category_id', $this->deepClean->id);
    }

    public function test_the_import_needs_a_department_in_column_k(): void
    {
        $actor = $this->makeUser(UserRoleEnum::SUPER_ADMIN, []);
        $path = $this->importFile([
            ['PPM-IMP-1', 'Cleaning plan', 'خطة', 'Monthly', 'Active', '2026-12-20', '', '', '', '', 'cleaning'],
            ['PPM-IMP-2', 'Code plan', 'خطة', 'Monthly', 'Active', '2026-12-20', '', '', '', '', 'MNT'],
            ['PPM-IMP-3', 'No department', 'خطة', 'Monthly', 'Active', '2026-12-20', '', '', '', '', ''],
            ['PPM-IMP-4', 'Unknown department', 'خطة', 'Monthly', 'Active', '2026-12-20', '', '', '', '', 'Plumbing'],
        ]);

        try {
            $result = app(PpmPlanTemplateImport::class)->import($path, ['site_id' => $this->site->id, 'actor_id' => $actor->id]);
        } finally {
            @unlink($path);
        }

        $this->assertCount(2, $result['created']);
        $this->assertSame([4, 5], array_column($result['errors'], 'row'));
        $this->assertStringContainsString('column K', $result['errors'][0]['message']);
        $this->assertSame($this->cleaning->id, (int) PpmPlan::query()->where('plan_number', 'PPM-IMP-1')->value('department_id'));
        $this->assertSame($this->maintenance->id, (int) PpmPlan::query()->where('plan_number', 'PPM-IMP-2')->value('department_id'));
    }

    public function test_the_import_reports_a_checklist_or_asset_the_site_does_not_have(): void
    {
        $actor = $this->makeUser(UserRoleEnum::SUPER_ADMIN, []);
        $otherSite = Site::query()->create([
            'company_id' => Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION])->id,
            'name' => ['en' => 'Other site', 'ar' => 'موقع آخر'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $asset = $this->makeAsset('SN-HERE');
        $foreignAsset = $this->makeAsset('SN-THERE');
        // Straight in the table: the app itself never moves an asset to another site.
        DB::table('assets')->where('id', $foreignAsset->id)->update(['site_id' => $otherSite->id]);
        $here = $this->makeChecklistAt($asset, $this->site);
        $there = $this->makeChecklistAt($foreignAsset, $otherSite);

        $row = fn (string $number, string $serial, string $checklists) => [$number, 'Plan', 'خطة', 'Monthly', 'Active', '2026-12-20', $serial, $checklists, '', '', 'cleaning'];
        $path = $this->importFile([
            $row('PPM-L-1', 'SN-HERE', (string) $here->id),
            $row('PPM-L-2', '', "{$here->id},{$there->id}"),
            $row('PPM-L-3', 'SN-THERE', (string) $here->id),
            $row('PPM-L-4', 'SN-NOWHERE', '999999'),
        ]);

        try {
            $result = app(PpmPlanTemplateImport::class)->import($path, ['site_id' => $this->site->id, 'actor_id' => $actor->id]);
        } finally {
            @unlink($path);
        }

        $this->assertSame([3, 4, 5], array_column($result['errors'], 'row'));
        $this->assertStringContainsString("Checklist {$there->id} (column H)", $result['errors'][0]['message']);
        $this->assertStringContainsString('"SN-THERE" (column G)', $result['errors'][1]['message']);
        $this->assertStringContainsString('column G', $result['errors'][2]['message']);
        $this->assertStringContainsString('Checklist 999999', $result['errors'][2]['message']);
        $this->assertSame(['PPM-L-1'], PpmPlan::query()->pluck('plan_number')->all());
    }

    public function test_company_admins_and_supervisors_see_only_their_departments_ppm_work(): void
    {
        $cleaningPlan = $this->makePlan($this->cleaning);
        $maintenancePlan = $this->makePlan($this->maintenance);
        $cleaningOrder = $this->makeOpenPpm($cleaningPlan);
        $maintenanceOrder = $this->makeOpenPpm($maintenancePlan);

        foreach ([UserRoleEnum::ADMIN, UserRoleEnum::SUPERVISOR] as $role) {
            Sanctum::actingAs($this->makeUser($role, [$this->cleaning]));

            $this->assertSame([$cleaningPlan->id], collect($this->getJson('/api/v1/ppm-plans')->assertOk()->json('data'))->pluck('id')->all(), $role);
            $this->getJson("/api/v1/ppm-plans/{$cleaningPlan->id}")->assertOk();
            $this->getJson("/api/v1/ppm-plans/{$maintenancePlan->id}")->assertForbidden();
            $this->getJson('/api/v1/ppm-plans/stats')->assertOk()->assertJsonPath('total', 1);

            $this->assertSame([$cleaningOrder->id], collect($this->getJson('/api/v1/open-ppms')->assertOk()->json('data'))->pluck('id')->all(), $role);
            $this->getJson("/api/v1/open-ppms/{$cleaningOrder->id}")->assertOk()->assertJsonPath('data.department_id', $this->cleaning->id);
            $this->getJson("/api/v1/open-ppms/{$maintenanceOrder->id}")->assertForbidden();
        }

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, []));
        $this->getJson('/api/v1/ppm-plans')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/open-ppms')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_technician_from_another_department_cannot_be_assigned(): void
    {
        $admin = $this->makeUser(UserRoleEnum::ADMIN, [$this->cleaning, $this->maintenance]);
        $cleaner = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->cleaning]);
        $mechanic = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->maintenance]);
        Sanctum::actingAs($admin);

        $plan = $this->makePlan($this->cleaning);
        $first = $this->makeOpenPpm($plan);
        $second = $this->makeOpenPpm($plan);

        $this->postJson("/api/v1/work-orders/{$first->id}/assign", ['assigned_to' => $mechanic->id])
            ->assertStatus(422)->assertJsonValidationErrors('assigned_to');
        $this->postJson('/api/v1/open-ppms/bulk', ['action' => 'assign', 'ids' => [$second->id], 'assigned_to' => $mechanic->id])
            ->assertOk()->assertJsonPath('failed', [['id' => $second->id, 'reason' => 'invalid_technician']]);
        $this->assertNull($first->refresh()->assigned_to);

        $this->postJson("/api/v1/work-orders/{$first->id}/assign", ['assigned_to' => $cleaner->id])->assertOk();
        $this->postJson('/api/v1/open-ppms/bulk', ['action' => 'assign', 'ids' => [$second->id], 'assigned_to' => $cleaner->id])
            ->assertOk()->assertJsonPath('succeeded', [$second->id]);

        $corrective = $this->makeOrder(['work_order_type' => WorkOrderTypeEnum::CORRECTIVE, 'department_id' => $this->cleaning->id]);
        $this->postJson("/api/v1/corrective-work-orders/{$corrective->id}/assign", ['assigned_to' => $mechanic->id])
            ->assertStatus(422)->assertJsonValidationErrors('assigned_to');
    }

    public function test_bulk_actions_skip_work_orders_of_other_departments(): void
    {
        $admin = $this->makeUser(UserRoleEnum::ADMIN, [$this->cleaning]);
        $cleaner = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->cleaning, $this->maintenance]);
        Sanctum::actingAs($admin);

        $hidden = $this->makeOpenPpm($this->makePlan($this->maintenance));

        $this->postJson('/api/v1/open-ppms/bulk', ['action' => 'assign', 'ids' => [$hidden->id], 'assigned_to' => $cleaner->id])
            ->assertOk()->assertJsonPath('failed', [['id' => $hidden->id, 'reason' => 'forbidden']]);
        $this->assertNull($hidden->refresh()->assigned_to);
    }

    public function test_moving_a_plan_moves_its_open_work_orders_and_unassigns_outside_technicians(): void
    {
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->cleaning, $this->maintenance]);
        $mechanic = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->maintenance]);
        $plan = $this->makePlan($this->maintenance);
        $open = $this->makeOpenPpm($plan, ['status' => WorkOrderStatusEnum::ASSIGNED, 'assigned_to' => $mechanic->id]);
        WorkOrderAssignment::query()->create(['work_order_id' => $open->id, 'assigned_to' => $mechanic->id, 'assigned_by' => $supervisor->id, 'assigned_at' => now()]);
        $closed = $this->makeOpenPpm($plan, ['status' => WorkOrderStatusEnum::CLOSED, 'assigned_to' => $mechanic->id, 'completed_at' => now()]);

        Sanctum::actingAs($supervisor);
        $this->putJson("/api/v1/ppm-plans/{$plan->id}", ['department_id' => $this->cleaning->id, 'department_category_id' => $this->deepClean->id])
            ->assertOk()
            ->assertJsonPath('data.department_id', $this->cleaning->id);

        $open->refresh();
        $this->assertSame($this->cleaning->id, (int) $open->department_id);
        $this->assertSame($this->deepClean->id, (int) $open->department_category_id);
        $this->assertNull($open->assigned_to);
        $this->assertSame(WorkOrderStatusEnum::SUBMITTED, (int) $open->status);
        $this->assertSame(0, WorkOrderAssignment::query()->where('work_order_id', $open->id)->count());

        // Finished work keeps the department that did it.
        $this->assertSame($this->maintenance->id, (int) $closed->refresh()->department_id);
        $this->assertSame($mechanic->id, (int) $closed->assigned_to);
    }

    public function test_the_ppm_departments_command_reports_and_fixes_missing_departments(): void
    {
        $plan = $this->makePlan($this->cleaning);
        $order = $this->makeOpenPpm($plan);
        DB::table('ppm_plans')->where('id', $plan->id)->update(['department_id' => null, 'department_category_id' => null]);
        DB::table('work_orders')->where('id', $order->id)->update(['department_id' => $this->cleaning->id]);

        $this->artisan('ppm:departments')
            ->expectsOutputToContain('PPM plans with a site and no department: 1')
            ->assertSuccessful();
        $this->assertNull($plan->refresh()->department_id);

        $this->artisan('ppm:departments', ['--fix' => true])->assertSuccessful();
        $this->assertSame($this->maintenance->id, (int) $plan->refresh()->department_id);
        $this->assertSame($this->maintenance->id, (int) $order->refresh()->department_id);

        $this->artisan('ppm:departments')
            ->expectsOutputToContain('PPM plans with a site and no department: 0')
            ->expectsOutputToContain("Open PPM work orders not in their plan's department: 0")
            ->assertSuccessful();
    }

    public function test_corrective_request_notices_go_to_the_requests_department_only(): void
    {
        Event::fake([NotificationEvent::class]);
        $cleaningSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->cleaning]);
        $cleaningAdmin = $this->makeUser(UserRoleEnum::ADMIN, [$this->cleaning]);
        $maintenanceSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance]);
        $maintenanceAdmin = $this->makeUser(UserRoleEnum::ADMIN, [$this->maintenance]);
        $siteManager = $this->makeUser(UserRoleEnum::SITE_MANAGER, []);

        $request = $this->makeOrder(['work_order_type' => WorkOrderTypeEnum::CORRECTIVE, 'department_id' => $this->cleaning->id]);
        (new SendCorrectiveWorkOrderCreatedNotifications())->handle(new CorrectiveWorkOrderCreated($request));

        $receivers = Event::dispatched(NotificationEvent::class)->map(fn (array $args) => $args[0]->receiver->id)->sort()->values()->all();
        $this->assertSame(collect([$cleaningSupervisor->id, $cleaningAdmin->id, $siteManager->id])->sort()->values()->all(), $receivers);
        $this->assertNotContains($maintenanceSupervisor->id, $receivers);
        $this->assertNotContains($maintenanceAdmin->id, $receivers);
    }

    public function test_department_analytics_count_ppm_work_orders(): void
    {
        $this->makeOpenPpm($this->makePlan($this->cleaning));
        $this->makeOrder(['work_order_type' => WorkOrderTypeEnum::CORRECTIVE, 'department_id' => $this->cleaning->id]);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, []));
        $this->getJson('/api/v1/reports/analytics?department_id='.$this->cleaning->id)
            ->assertOk()
            ->assertJsonPath('kpis.total_requests', 2);
    }

    /**
     * @param  list<Department>  $departments
     */
    private function makeUser(string $role, array $departments): User
    {
        $user = User::factory()->create([
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $this->site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);
        $user->assignedDepartments()->syncWithoutDetaching(array_map(fn (Department $department) => $department->id, $departments));

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePlan(Department $department, ?int $categoryId = null, array $overrides = []): PpmPlan
    {
        return PpmPlan::query()->create(array_merge([
            'plan_number' => 'PPM-'.Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'خطة'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $this->site->id,
            'department_id' => $department->id,
            'department_category_id' => $categoryId,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOpenPpm(PpmPlan $plan, array $overrides = []): WorkOrder
    {
        return $this->makeOrder(array_merge([
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => '2026-12-17',
            'target_resolution_at' => now()->addWeek(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(array $overrides): WorkOrder
    {
        return WorkOrder::query()->create(array_merge([
            'site_id' => $this->site->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'P1-32 test',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => User::factory()->create()->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
        ], $overrides));
    }

    private function makeChecklistAt(Asset $asset, Site $site): Checklist
    {
        $checklist = Checklist::query()->create(['name' => ['en' => 'Checklist', 'ar' => 'قائمة'], 'asset_id' => $asset->id, 'site_id' => $site->id, 'frequency' => FrequencyEnum::MONTHLY]);
        $checklist->sites()->syncWithoutDetaching([$site->id]);

        return $checklist;
    }

    private function makeAsset(string $serial): Asset
    {
        $categoryId = DB::table('asset_categories')->insertGetId([
            'name' => json_encode(['en' => 'Category '.$serial], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Asset::query()->create([
            'serial_number' => $serial,
            'name' => ['en' => 'Asset '.$serial],
            'category_id' => $categoryId,
            'site_id' => $this->site->id,
            'status' => 1,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function planPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => ['en' => 'Monthly cleaning', 'ar' => 'نظافة شهرية'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'start_date' => '2026-12-17',
            'site_id' => $this->site->id,
        ], $overrides);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function importFile(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PPM Plans');
        $sheet->fromArray([array_fill(0, 11, 'Header'), ...$rows]);

        $path = storage_path('app/temp/ppm_import_'.uniqid().'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
