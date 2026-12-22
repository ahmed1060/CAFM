<?php

namespace Tests\Feature\Departments;

use App\Enums\CompanyTypeEnum;
use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Company;
use App\Models\CompanyDefaultSla;
use App\Models\Department;
use App\Models\DepartmentCategory;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\LegacyServiceTypes;
use App\Support\MaintenanceDepartment;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-31 (decision D1, plan 1.C step 9): Work Order Type is merged into Department. A request
 * picks a department and one of its categories, SLAs are set per department, a site offers a
 * chosen set of departments, and old app versions that still send service_type keep working.
 */
class DepartmentServiceTypeMergeTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Department $maintenance;

    private Department $cleaning;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-15 10:00:00');

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = $this->makeSite($this->company);
        $this->maintenance = Department::query()->findOrFail(MaintenanceDepartment::id($this->company->id));
        $this->cleaning = Department::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => 'Cleaning', 'ar' => 'تنظيف'],
            'code' => 'CLN',
            'service_class' => ServiceClassEnum::SOFT,
            'active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_the_maintenance_department_comes_with_its_code_class_and_categories(): void
    {
        $this->assertSame('MNT', $this->maintenance->code);
        $this->assertSame(ServiceClassEnum::HARD, (int) $this->maintenance->service_class);
        $this->assertSame(
            ['Civil', 'Electrical', 'Mechanical', 'Plumbing', 'Fire Fighting', 'Fire Alarm', 'HVAC'],
            $this->maintenance->categories()->get()->map(fn ($c) => $c->getTranslation('name', 'en'))->all()
        );
    }

    public function test_a_request_picks_a_department_and_category(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $electrical = $this->category($this->maintenance, 'Electrical');

        $id = $this->postJson('/api/v1/corrective-work-orders', $this->payload([
            'department_id' => $this->maintenance->id,
            'department_category_id' => $electrical->id,
        ]))->assertSuccessful()
            ->assertJsonPath('data.department_id', $this->maintenance->id)
            ->assertJsonPath('data.department_category_id', $electrical->id)
            ->json('data.id');

        $order = WorkOrder::query()->findOrFail($id);
        $this->assertSame($electrical->id, (int) $order->department_category_id);
        $this->assertNull($order->service_type);
        $this->assertNull($order->maintenance_category);

        $this->getJson("/api/v1/corrective-work-orders/{$id}")->assertOk()
            ->assertJsonPath('data.department_category.name.en', 'Electrical');
    }

    public function test_a_department_with_categories_needs_one_of_its_own(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $sweeping = $this->cleaning->categories()->create(['name' => ['en' => 'Sweeping', 'ar' => 'كنس'], 'active' => true]);

        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->maintenance->id]))
            ->assertStatus(422)->assertJsonValidationErrors('department_category_id');
        $this->postJson('/api/v1/corrective-work-orders', $this->payload([
            'department_id' => $this->maintenance->id,
            'department_category_id' => $sweeping->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('department_category_id');

        $sweeping->update(['active' => false]);
        // No active category left, so Cleaning needs none.
        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->cleaning->id]))
            ->assertSuccessful();
    }

    public function test_the_sla_comes_from_the_department_then_the_company_default_then_none(): void
    {
        SiteServiceSla::query()->create($this->slaRow(['department_id' => $this->cleaning->id, 'resolution_time_during_minutes' => 60, 'resolution_time_after_minutes' => 60]));
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $cleaningOrder = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->cleaning->id]))
            ->assertSuccessful()->json('data.id');
        $this->assertSame('2026-12-15 11:00:00', WorkOrder::query()->find($cleaningOrder)->target_resolution_at->format('Y-m-d H:i:s'));

        // Maintenance has no SLA at the site and the company has no default: No SLA.
        $civil = $this->category($this->maintenance, 'Civil');
        $none = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->maintenance->id, 'department_category_id' => $civil->id]))
            ->assertSuccessful()->json('data.id');
        $this->assertNull(WorkOrder::query()->find($none)->target_resolution_at);

        // P1-29: the company default fills in for a department with no site SLA.
        CompanyDefaultSla::query()->create([
            'company_id' => $this->company->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'response_time_during_minutes' => 30,
            'resolution_time_during_minutes' => 120,
            'response_time_after_minutes' => 30,
            'resolution_time_after_minutes' => 120,
        ]);
        $fallback = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->maintenance->id, 'department_category_id' => $civil->id]))
            ->assertSuccessful()->json('data.id');
        $this->assertSame('2026-12-15 12:00:00', WorkOrder::query()->find($fallback)->target_resolution_at->format('Y-m-d H:i:s'));

        // Moving the request to Cleaning works the SLA out again from Cleaning's.
        $this->putJson("/api/v1/corrective-work-orders/{$fallback}", ['department_id' => $this->cleaning->id])->assertSuccessful();
        $moved = WorkOrder::query()->find($fallback);
        $this->assertSame('2026-12-15 11:00:00', $moved->target_resolution_at->format('Y-m-d H:i:s'));
        $this->assertNull($moved->department_category_id);
    }

    public function test_a_department_the_site_does_not_offer_is_refused(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $offerings = $this->getJson("/api/v1/sites/{$this->site->id}/departments")->assertOk()->json('data');
        $this->assertSame([true, true], array_column($offerings, 'offered'));

        $this->putJson("/api/v1/sites/{$this->site->id}/departments", ['department_ids' => [$this->maintenance->id]])
            ->assertOk()
            ->assertJsonPath('data.1.offered', false);

        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->cleaning->id]))
            ->assertStatus(422)->assertJsonValidationErrors('department_id');

        $ids = collect($this->getJson("/api/v1/departments/options?site_id={$this->site->id}")->assertOk()->json('data'))->pluck('id')->all();
        $this->assertSame([$this->maintenance->id], $ids);

        // Only the site's own company's departments can be offered.
        $other = Department::query()->create(['company_id' => Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION])->id, 'name' => ['en' => 'X', 'ar' => 'X'], 'active' => true]);
        $this->putJson("/api/v1/sites/{$this->site->id}/departments", ['department_ids' => [$other->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');
    }

    public function test_new_sites_and_departments_are_offered_by_default(): void
    {
        $newSite = $this->makeSite($this->company);
        $this->assertEqualsCanonicalizing([$this->maintenance->id, $this->cleaning->id], $newSite->departments()->pluck('departments.id')->all());

        $security = Department::query()->create(['company_id' => $this->company->id, 'name' => ['en' => 'Security', 'ar' => 'أمن'], 'active' => true]);
        $this->assertEqualsCanonicalizing([$this->site->id, $newSite->id], $security->sites()->pluck('sites.id')->all());
    }

    public function test_the_options_list_each_departments_active_categories(): void
    {
        $this->category($this->maintenance, 'HVAC')->update(['active' => false]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER));

        $maintenance = collect($this->getJson('/api/v1/departments/options')->assertOk()->json('data'))
            ->firstWhere('id', $this->maintenance->id);

        $this->assertSame('MNT', $maintenance['code']);
        $this->assertSame(ServiceClassEnum::HARD, $maintenance['service_class']);
        $names = array_map(fn ($c) => $c['name']['en'], $maintenance['categories']);
        $this->assertContains('Civil', $names);
        $this->assertNotContains('HVAC', $names);
    }

    public function test_the_old_service_type_payload_still_creates_a_request(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER));

        $maintenance = $this->postJson('/api/v1/corrective-work-orders', $this->payload([
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => MaintenanceCategoryEnum::ELECTRICAL,
        ]))->assertSuccessful()->json('data.id');
        $order = WorkOrder::query()->find($maintenance);
        $this->assertSame($this->maintenance->id, (int) $order->department_id);
        $this->assertSame($this->category($this->maintenance, 'Electrical')->id, (int) $order->department_category_id);

        $cleaning = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['service_type' => ServiceTypeEnum::CLEANING]))
            ->assertSuccessful()->json('data.id');
        $this->assertSame($this->cleaning->id, (int) WorkOrder::query()->find($cleaning)->department_id);

        // No Landscape department in this company: the request goes to Maintenance.
        $landscape = $this->postJson('/api/v1/corrective-work-orders', $this->payload([
            'service_type' => ServiceTypeEnum::LANDSCAPE,
            'maintenance_category' => MaintenanceCategoryEnum::CIVIL,
        ]))->assertSuccessful()->json('data.id');
        $this->assertSame($this->maintenance->id, (int) WorkOrder::query()->find($landscape)->department_id);
    }

    public function test_the_old_sla_payload_is_set_on_the_department(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $this->postJson('/api/v1/site-service-slas', $this->slaRow(['service_type' => ServiceTypeEnum::CLEANING]))
            ->assertSuccessful()
            ->assertJsonPath('data.department_id', $this->cleaning->id)
            ->assertJsonPath('data.department.name.en', 'Cleaning');

        $this->postJson('/api/v1/site-service-slas', $this->slaRow(['department_id' => $this->cleaning->id]))
            ->assertStatus(422);

        $foreign = Department::query()->create(['company_id' => Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION])->id, 'name' => ['en' => 'X', 'ar' => 'X'], 'active' => true]);
        $this->postJson('/api/v1/site-service-slas', $this->slaRow(['department_id' => $foreign->id, 'priority' => WorkOrderPriorityEnum::HIGH]))
            ->assertStatus(422);
    }

    public function test_a_company_admin_manages_categories_codes_and_classes(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::ADMIN));
        $base = "/api/v1/departments/{$this->cleaning->id}/categories";

        $id = $this->postJson($base, ['name' => ['en' => 'Windows', 'ar' => 'نوافذ'], 'sort_order' => 2])
            ->assertCreated()->json('data.id');
        $this->putJson("{$base}/{$id}", ['active' => false])->assertOk()->assertJsonPath('data.active', false);
        $this->getJson($base)->assertOk()->assertJsonPath('data.0.name.en', 'Windows');
        $this->deleteJson("{$base}/{$id}")->assertOk();
        $this->assertSoftDeleted('department_categories', ['id' => $id]);

        $this->putJson("/api/v1/departments/{$this->cleaning->id}", ['code' => 'MNT'])
            ->assertStatus(422)->assertJsonValidationErrors('code');
        $this->putJson("/api/v1/departments/{$this->cleaning->id}", ['code' => 'CLEAN', 'service_class' => ServiceClassEnum::HARD])
            ->assertOk()->assertJsonPath('data.code', 'CLEAN')->assertJsonPath('data.service_class', ServiceClassEnum::HARD);

        // Another company's department is out of reach.
        $foreign = Department::query()->create(['company_id' => Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION])->id, 'name' => ['en' => 'X', 'ar' => 'X'], 'active' => true]);
        $this->postJson("/api/v1/departments/{$foreign->id}/categories", ['name' => ['en' => 'Y', 'ar' => 'Y']])->assertNotFound();

        // A deleted department frees its code.
        $this->deleteJson("/api/v1/departments/{$this->cleaning->id}")->assertOk();
        $this->postJson('/api/v1/departments', ['name' => ['en' => 'Cleaning 2', 'ar' => 'تنظيف ٢'], 'code' => 'CLEAN'])->assertSuccessful();
    }

    public function test_reports_group_requests_by_department(): void
    {
        $this->makeOrder(['department_id' => $this->cleaning->id, 'status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $response = $this->getJson('/api/v1/reports/analytics?company_id='.$this->company->id)->assertOk();
        $rows = $response->json('data.department_performance') ?? $response->json('department_performance');
        $cleaning = collect($rows)->firstWhere('department_id', $this->cleaning->id);

        $this->assertSame(1, $cleaning['total_requests']);
        $this->assertSame('Cleaning', $cleaning['name']['en']);
        $this->assertNotNull($response->json('data.service_type_performance') ?? $response->json('service_type_performance'));
    }

    public function test_the_migration_moves_old_data_and_reports_mismatches(): void
    {
        // Legacy state: no offerings, no categories, no codes; an SLA and requests by service type.
        DB::table('department_site')->delete();
        DB::table('department_categories')->delete();
        DB::table('departments')->update(['code' => null, 'service_class' => null]);
        $sla = SiteServiceSla::query()->create($this->slaRow(['service_type' => ServiceTypeEnum::LANDSCAPE]));
        DB::table('site_service_slas')->where('id', $sla->id)->update(['department_id' => null]);
        $electrical = $this->makeOrder(['department_id' => $this->maintenance->id, 'service_type' => ServiceTypeEnum::MAINTENANCE, 'maintenance_category' => MaintenanceCategoryEnum::ELECTRICAL]);
        $mismatch = $this->makeOrder(['department_id' => $this->maintenance->id, 'service_type' => ServiceTypeEnum::CLEANING]);

        $migration = require database_path('migrations/2026_12_17_110100_move_service_types_to_departments.php');
        $migration->up();
        $migration->up(); // running it again changes nothing

        // A company with no department for Landscape gets an Agriculture department (owner, 20 Dec 2026).
        $agriculture = Department::query()->where('company_id', $this->company->id)->where('code', 'AGR')->firstOrFail();
        $this->assertSame('Agriculture', $agriculture->getTranslation('name', 'en'));
        $this->assertSame(ServiceClassEnum::SOFT, (int) $agriculture->service_class);
        $this->assertSame('MNT', $this->maintenance->fresh()->code);
        $this->assertSame('HK', $this->cleaning->fresh()->code);
        $this->assertSame(7, $this->maintenance->categories()->count());

        $this->assertSame($agriculture->id, (int) $sla->fresh()->department_id);
        $this->assertSame($this->category($this->maintenance, 'Electrical')->id, (int) $electrical->fresh()->department_category_id);
        $this->assertSame(3, DB::table('department_site')->where('site_id', $this->site->id)->count());

        $rows = DB::table('work_order_department_mismatches')->get();
        $this->assertCount(1, $rows);
        $this->assertSame($mismatch->id, (int) $rows[0]->work_order_id);
        $this->assertSame('Cleaning', $rows[0]->service_type_name);
        $this->assertSame('Maintenance', $rows[0]->department_name);
        $this->assertSame($this->maintenance->id, (int) $mismatch->fresh()->department_id, 'mismatched requests are not changed');

        Storage::fake('local');
        $this->artisan('work-orders:department-mismatches', ['--path' => 'reports/mismatches.csv'])
            ->expectsOutputToContain('1 corrective request(s)')
            ->assertSuccessful();
        $csv = Storage::disk('local')->get('reports/mismatches.csv');
        $this->assertStringContainsString($mismatch->wo_number, $csv);
    }

    public function test_house_keeping_and_agriculture_stand_for_cleaning_and_landscape(): void
    {
        // Owner, 20 Dec 2026: no second Cleaning or Landscape department next to House Keeping and Agriculture.
        $other = Company::query()->create(['name' => 'Gardenia FM', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = $this->makeSite($other);
        $houseKeeping = Department::query()->create(['company_id' => $other->id, 'name' => ['en' => 'House Keeping', 'ar' => 'نظافه'], 'active' => true]);
        $agriculture = Department::query()->create(['company_id' => $other->id, 'name' => ['en' => 'Agriculture', 'ar' => 'زراعه'], 'active' => true]);

        // Installed apps that still send a service type.
        $this->assertSame($houseKeeping->id, LegacyServiceTypes::departmentId($other->id, ServiceTypeEnum::CLEANING, create: false));
        $this->assertSame($agriculture->id, LegacyServiceTypes::departmentId($other->id, ServiceTypeEnum::LANDSCAPE, create: false));

        // The release migration on legacy data.
        $order = $this->makeOrder(['site_id' => $site->id, 'department_id' => $houseKeeping->id, 'service_type' => ServiceTypeEnum::CLEANING]);
        $sla = SiteServiceSla::query()->create($this->slaRow(['site_id' => $site->id, 'service_type' => ServiceTypeEnum::LANDSCAPE]));
        DB::table('site_service_slas')->where('id', $sla->id)->update(['department_id' => null]);
        DB::table('departments')->whereIn('id', [$houseKeeping->id, $agriculture->id])->update(['code' => null, 'service_class' => null]);

        $migration = require database_path('migrations/2026_12_17_110100_move_service_types_to_departments.php');
        $migration->up();

        $this->assertSame('HK', $houseKeeping->fresh()->code);
        $this->assertSame('AGR', $agriculture->fresh()->code);
        $this->assertSame(ServiceClassEnum::SOFT, (int) $houseKeeping->fresh()->service_class);
        $this->assertSame(0, Department::query()->where('company_id', $other->id)->whereIn('name->en', ['Cleaning', 'Landscape'])->count());
        $this->assertSame($agriculture->id, (int) $sla->fresh()->department_id);
        $this->assertFalse(DB::table('work_order_department_mismatches')->where('work_order_id', $order->id)->exists());
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'site_id' => $this->site->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak in bathroom',
        ], $overrides);
    }

    /** @param array<string, mixed> $overrides */
    private function slaRow(array $overrides = []): array
    {
        return array_merge([
            'site_id' => $this->site->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'response_time_during_minutes' => 30,
            'resolution_time_during_minutes' => 600,
            'response_time_after_minutes' => 30,
            'resolution_time_after_minutes' => 600,
        ], $overrides);
    }

    private function category(Department $department, string $name): DepartmentCategory
    {
        return DepartmentCategory::query()
            ->where('department_id', $department->id)
            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(name, '$.en')) = ?", [$name])
            ->firstOrFail();
    }

    private function makeSite(Company $company): Site
    {
        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia '.uniqid(), 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function makeOrder(array $overrides = []): WorkOrder
    {
        $id = DB::table('work_orders')->insertGetId(array_merge([
            'wo_number' => 'CWO-'.random_int(100000, 999999),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => $this->site->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'description' => 'Leak',
            'created_by' => User::factory()->create()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));

        return WorkOrder::query()->findOrFail($id);
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create([
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $this->site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }
}
