<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\MaintenanceCategoryEnum;
use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Models\Company;
use App\Models\CompanyDefaultSla;
use App\Models\Department;
use App\Models\DepartmentCategory;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\User;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * P1-29: corrective department integrity (WO-02, WO-04, FRM-26, WO-05, INT-10, INT-08)
 * and the company default SLA (owner decision 2026-12-15).
 */
class CorrectiveDepartmentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    private Department $maintenance;

    private Department $cleaning;

    private DepartmentCategory $civil;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-15 10:00:00');

        $this->company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->cleaning = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true, 'company_id' => $this->company->id]);
        $this->maintenance = Department::query()->create(['name' => ['en' => 'Maintenance', 'ar' => 'الصيانة'], 'active' => true, 'company_id' => $this->company->id]);
        // P1-31 (D1): categories belong to a department.
        $this->civil = $this->maintenance->categories()->create(['name' => ['en' => 'Civil', 'ar' => 'مدني'], 'active' => true, 'sort_order' => 1]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- WO-02: every corrective has a department ----

    public function test_a_request_without_a_department_goes_to_maintenance(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['site_id' => $this->site->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.department_id', $this->maintenance->id);
    }

    public function test_the_department_cannot_be_cleared_on_edit(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $order = $this->makeOrder();

        $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['department_id' => null])
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');

        $this->assertSame($this->maintenance->id, (int) $order->fresh()->department_id);
    }

    // CC-25: before a technician is chosen, a request raised to the wrong department can be moved.
    public function test_a_supervisor_moves_a_request_waiting_for_assignment_to_another_department(): void
    {
        Event::fake([NotificationEvent::class]);
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance->id]);
        $sameDepartment = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance->id]);
        $newSupervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->cleaning->id]);
        $newAdmin = $this->makeUser(UserRoleEnum::ADMIN, [$this->cleaning->id]);
        $this->siteSla(WorkOrderPriorityEnum::MEDIUM, 60, 120, $this->cleaning->id);
        $order = $this->makeOrder(['department_category_id' => $this->civil->id]);

        Carbon::setTestNow('2026-12-15 10:30:00');
        Sanctum::actingAs($supervisor);
        $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['department_id' => $this->cleaning->id])
            ->assertSuccessful();

        $fresh = $order->fresh();
        $this->assertSame($this->cleaning->id, (int) $fresh->department_id);
        $this->assertNull($fresh->department_category_id);
        $this->assertSame(WorkOrderStatusEnum::SUBMITTED, (int) $fresh->status);
        $this->assertSame('2026-12-15 12:00:00', $fresh->target_resolution_at->format('Y-m-d H:i:s'), 'The new department\'s SLA, from when it was raised.');

        $told = Event::dispatched(NotificationEvent::class)->map(fn (array $args) => $args[0]->receiver->id)->all();
        $this->assertEqualsCanonicalizing([$newSupervisor->id, $newAdmin->id], $told);
        $this->assertNotContains($sameDepartment->id, $told);

        // It is the other department's request now.
        $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['department_id' => $this->maintenance->id, 'department_category_id' => $this->civil->id])
            ->assertForbidden();
    }

    public function test_the_department_can_only_be_changed_while_the_request_waits_for_assignment(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance->id]));

        $held = $this->makeOrder(['status' => WorkOrderStatusEnum::ON_HOLD]);
        $this->putJson("/api/v1/corrective-work-orders/{$held->id}", ['department_id' => $this->cleaning->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');

        // On hold with nobody on it (CC-28): not even to another of the supervisor's own departments.
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance->id, $this->cleaning->id]));
        $this->putJson("/api/v1/corrective-work-orders/{$held->id}", ['department_id' => $this->cleaning->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');

        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->maintenance->id]);
        $assigned = $this->makeOrder(['status' => WorkOrderStatusEnum::ASSIGNED, 'assigned_to' => $technician->id]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $this->putJson("/api/v1/corrective-work-orders/{$held->id}", ['department_id' => $this->cleaning->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');
        $this->putJson("/api/v1/corrective-work-orders/{$assigned->id}", ['department_id' => $this->cleaning->id])
            ->assertForbidden();

        $this->assertSame($this->maintenance->id, (int) $held->fresh()->department_id);
        $this->assertSame($this->maintenance->id, (int) $assigned->fresh()->department_id);
    }

    public function test_the_backfill_gives_old_requests_and_staff_a_department(): void
    {
        $order = $this->makeOrder(['department_id' => null]);
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN);
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER);

        $migration = require database_path('migrations/2026_12_15_150000_backfill_missing_departments.php');
        $migration->up();

        $this->assertSame($this->maintenance->id, (int) $order->fresh()->department_id);
        $this->assertSame([$this->maintenance->id], $technician->fresh()->getAssignedDepartmentIds());
        $this->assertSame([], $client->fresh()->getAssignedDepartmentIds());
    }

    // ---- WO-04 / FRM-26: edits ----

    public function test_changing_the_priority_needs_the_permission(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, [$this->maintenance->id]));
        $order = $this->makeOrder();

        $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['priority' => WorkOrderPriorityEnum::EMERGENCY])
            ->assertStatus(422)
            ->assertJsonValidationErrors('priority');

        $this->assertSame(WorkOrderPriorityEnum::MEDIUM, (int) $order->fresh()->priority);
    }

    public function test_changing_the_priority_works_out_the_sla_again_from_when_it_was_raised(): void
    {
        $this->siteSla(WorkOrderPriorityEnum::MEDIUM, 240, 1440);
        $this->siteSla(WorkOrderPriorityEnum::HIGH, 60, 480);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $id = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['site_id' => $this->site->id]))
            ->assertSuccessful()->json('data.id');
        $this->assertSame('2026-12-16 10:00:00', WorkOrder::query()->find($id)->target_resolution_at->format('Y-m-d H:i:s'));

        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->putJson("/api/v1/corrective-work-orders/{$id}", ['priority' => WorkOrderPriorityEnum::HIGH])->assertSuccessful();

        $order = WorkOrder::query()->find($id);
        $this->assertSame('2026-12-15 11:00:00', $order->target_response_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-15 18:00:00', $order->target_resolution_at->format('Y-m-d H:i:s'));
    }

    public function test_moving_away_from_maintenance_clears_the_category(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $order = $this->makeOrder(['department_category_id' => $this->civil->id]);

        // P1-31 (D1): an old app's service type moves the request to the same-named department.
        $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['service_type' => ServiceTypeEnum::CLEANING])
            ->assertSuccessful();

        $this->assertSame($this->cleaning->id, (int) $order->fresh()->department_id);
        $this->assertNull($order->fresh()->department_category_id);
    }

    public function test_maintenance_sent_as_text_still_needs_a_category(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $order = $this->makeOrder(['department_id' => $this->cleaning->id, 'service_type' => ServiceTypeEnum::CLEANING, 'maintenance_category' => null]);

        // P1-31 (D1): an old app moving the request to Maintenance still needs its category.
        $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['service_type' => '1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('maintenance_category');
    }

    public function test_a_request_with_an_unknown_priority_is_refused(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['site_id' => $this->site->id, 'priority' => 9]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('priority');
    }

    // ---- WO-05 / INT-10: SLA source ----

    public function test_the_company_default_sla_is_used_when_the_site_has_none(): void
    {
        CompanyDefaultSla::query()->create([
            'company_id' => $this->company->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'response_time_during_minutes' => 30,
            'resolution_time_during_minutes' => 120,
            'response_time_after_minutes' => 30,
            'resolution_time_after_minutes' => 120,
        ]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $id = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['site_id' => $this->site->id]))
            ->assertSuccessful()->json('data.id');

        $this->assertSame('2026-12-15 12:00:00', WorkOrder::query()->find($id)->target_resolution_at->format('Y-m-d H:i:s'));
    }

    public function test_the_site_sla_wins_over_the_company_default(): void
    {
        CompanyDefaultSla::query()->create([
            'company_id' => $this->company->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'response_time_during_minutes' => 30,
            'resolution_time_during_minutes' => 120,
            'response_time_after_minutes' => 30,
            'resolution_time_after_minutes' => 120,
        ]);
        $this->siteSla(WorkOrderPriorityEnum::MEDIUM, 240, 1440);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $id = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['site_id' => $this->site->id]))
            ->assertSuccessful()->json('data.id');

        $this->assertSame('2026-12-16 10:00:00', WorkOrder::query()->find($id)->target_resolution_at->format('Y-m-d H:i:s'));
    }

    public function test_with_no_sla_anywhere_the_request_has_no_targets_and_reports_count_it_apart(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));

        $id = $this->postJson('/api/v1/corrective-work-orders', $this->payload(['site_id' => $this->site->id]))
            ->assertSuccessful()->json('data.id');
        $this->assertNull(WorkOrder::query()->find($id)->target_resolution_at);

        WorkOrder::query()->whereKey($id)->update([
            'status' => WorkOrderStatusEnum::CLOSED,
            'completed_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/reports/analytics?company_id='.$this->company->id)->assertOk();
        $kpis = $response->json('data.kpis') ?? $response->json('kpis');
        $this->assertSame(0, $kpis['sla_compliance_percent']);
        $this->assertSame(1, $kpis['no_sla_count']);
    }

    public function test_a_deleted_site_sla_can_be_set_again(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $sla = $this->siteSla(WorkOrderPriorityEnum::MEDIUM, 240, 1440);
        $this->deleteJson("/api/v1/site-service-slas/{$sla->id}")->assertOk();

        $this->postJson('/api/v1/site-service-slas', [
            'site_id' => $this->site->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'response_time_during_minutes' => 60,
            'resolution_time_during_minutes' => 600,
            'response_time_after_minutes' => 60,
            'resolution_time_after_minutes' => 600,
        ])->assertSuccessful();
    }

    // ---- Company default SLA endpoints ----

    public function test_a_company_admin_sets_and_clears_the_default_sla(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::ADMIN, [$this->maintenance->id]));
        $url = "/api/v1/companies/{$this->company->id}/default-slas";

        $this->getJson($url)->assertOk()->assertExactJson(['data' => []]);

        $this->putJson($url, ['slas' => [
            $this->defaultRow(WorkOrderPriorityEnum::HIGH, 60, 480),
            $this->defaultRow(WorkOrderPriorityEnum::LOW, 480, 4320),
        ]])->assertOk();
        $this->assertSame([2, 4], $this->getJson($url)->json('data.*.priority'));

        // Leaving a priority out removes it.
        $this->putJson($url, ['slas' => [$this->defaultRow(WorkOrderPriorityEnum::HIGH, 90, 600)]])->assertOk();
        $this->assertSame([90], $this->getJson($url)->json('data.*.response_time_during_minutes'));

        $this->putJson($url, ['slas' => []])->assertOk();
        $this->assertSame(0, CompanyDefaultSla::query()->count());

        $this->putJson($url, ['slas' => [
            $this->defaultRow(WorkOrderPriorityEnum::HIGH, 60, 480),
            $this->defaultRow(WorkOrderPriorityEnum::HIGH, 60, 480),
        ]])->assertStatus(422);
    }

    public function test_a_site_manager_can_view_but_not_change_the_default_sla(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER));
        $url = "/api/v1/companies/{$this->company->id}/default-slas";

        $this->getJson($url)->assertOk();
        $this->putJson($url, ['slas' => []])->assertForbidden();
    }

    public function test_another_companys_admin_cannot_touch_the_default_sla(): void
    {
        $other = Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::ADMIN, [$this->maintenance->id]));

        $this->getJson("/api/v1/companies/{$other->id}/default-slas")->assertForbidden();
        $this->putJson("/api/v1/companies/{$other->id}/default-slas", ['slas' => []])->assertForbidden();
    }

    // ---- Default SLA permissions (2026-12-17) ----

    public function test_the_default_sla_follows_its_own_permissions_not_the_role(): void
    {
        $url = "/api/v1/companies/{$this->company->id}/default-slas";

        // A site manager loses the card once the role no longer holds default_sla.view.
        Role::findByName(UserRoleEnum::SITE_MANAGER, 'web')->revokePermissionTo(PermissionEnum::DEFAULT_SLA_VIEW);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER));
        $this->getJson($url)->assertForbidden();

        // And can save once the role holds default_sla.edit, still only for their own company.
        Role::findByName(UserRoleEnum::SITE_MANAGER, 'web')->givePermissionTo([PermissionEnum::DEFAULT_SLA_VIEW, PermissionEnum::DEFAULT_SLA_EDIT]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER));
        $this->putJson($url, ['slas' => [$this->defaultRow(WorkOrderPriorityEnum::HIGH, 60, 480)]])->assertOk();
        $other = Company::query()->create(['name' => 'Other', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->putJson("/api/v1/companies/{$other->id}/default-slas", ['slas' => []])->assertForbidden();
    }

    public function test_roles_without_default_sla_permissions_cannot_see_it(): void
    {
        $url = "/api/v1/companies/{$this->company->id}/default-slas";

        foreach ([UserRoleEnum::SUPERVISOR, UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER] as $role) {
            Sanctum::actingAs($this->makeUser($role, [$this->maintenance->id]));
            $this->getJson($url)->assertForbidden();
            $this->putJson($url, ['slas' => []])->assertForbidden();
        }
    }

    public function test_the_migration_keeps_default_sla_access_as_it_was(): void
    {
        $both = [PermissionEnum::DEFAULT_SLA_VIEW, PermissionEnum::DEFAULT_SLA_EDIT];
        foreach ([UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN, UserRoleEnum::SITE_MANAGER] as $role) {
            Role::findByName($role, 'web')->revokePermissionTo(Role::findByName($role, 'web')->permissions->whereIn('name', $both));
        }

        $migration = require database_path('migrations/2026_12_17_180000_grant_default_sla_permissions.php');
        $migration->up();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $holds = fn (string $role, string $permission) => Role::findByName($role, 'web')->hasPermissionTo($permission);
        foreach ([UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN] as $role) {
            $this->assertTrue($holds($role, PermissionEnum::DEFAULT_SLA_VIEW));
            $this->assertTrue($holds($role, PermissionEnum::DEFAULT_SLA_EDIT));
        }
        $this->assertTrue($holds(UserRoleEnum::SITE_MANAGER, PermissionEnum::DEFAULT_SLA_VIEW));
        $this->assertFalse($holds(UserRoleEnum::SITE_MANAGER, PermissionEnum::DEFAULT_SLA_EDIT));
        foreach ([UserRoleEnum::SUPERVISOR, UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER] as $role) {
            $this->assertFalse($holds($role, PermissionEnum::DEFAULT_SLA_VIEW));
        }
    }

    // ---- INT-08: staff need a department ----

    public function test_a_technician_cannot_be_created_without_a_department(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $payload = [
            'company_id' => $this->company->id,
            'site_ids' => [$this->site->id],
            'first_name' => 'Omar',
            'last_name' => 'Ali',
            'email' => 'omar@example.test',
            'password' => 'Password1',
            'role' => UserRoleEnum::TECHNICIAN,
        ];

        $this->postJson('/api/v1/users', $payload)->assertStatus(422)->assertJsonValidationErrors('department_ids');
        $this->postJson('/api/v1/users', $payload + ['department_ids' => [$this->maintenance->id]])->assertSuccessful();
    }

    public function test_a_supervisors_departments_cannot_be_cleared(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance->id]);

        $this->postJson("/api/v1/users/{$supervisor->id}/assign-departments", ['department_ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');
        $this->putJson("/api/v1/users/{$supervisor->id}", ['department_ids' => []])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');

        $this->assertSame([$this->maintenance->id], $supervisor->fresh()->getAssignedDepartmentIds());
    }

    public function test_other_roles_can_have_their_departments_cleared(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN));
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, [$this->maintenance->id]);

        $this->postJson("/api/v1/users/{$manager->id}/assign-departments", ['department_ids' => []])->assertOk();

        $this->assertSame([], $manager->fresh()->getAssignedDepartmentIds());
    }

    // ---- helpers ----

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => MaintenanceCategoryEnum::CIVIL,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak in bathroom',
        ], $overrides);
    }

    /**
     * @return array<string, int>
     */
    private function defaultRow(int $priority, int $response, int $resolution): array
    {
        return [
            'priority' => $priority,
            'response_time_during_minutes' => $response,
            'resolution_time_during_minutes' => $resolution,
            'response_time_after_minutes' => $response,
            'resolution_time_after_minutes' => $resolution,
        ];
    }

    private function siteSla(int $priority, int $response, int $resolution, ?int $departmentId = null): SiteServiceSla
    {
        return SiteServiceSla::query()->create([
            'site_id' => $this->site->id,
            'department_id' => $departmentId ?? $this->maintenance->id,
            'priority' => $priority,
            'response_time_during_minutes' => $response,
            'resolution_time_during_minutes' => $resolution,
            'response_time_after_minutes' => $response,
            'resolution_time_after_minutes' => $resolution,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(array $overrides = []): WorkOrder
    {
        $id = DB::table('work_orders')->insertGetId(array_merge([
            'wo_number' => 'CWO-'.random_int(100000, 999999),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => $this->site->id,
            'department_id' => $this->maintenance->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => MaintenanceCategoryEnum::CIVIL,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'description' => 'Leak',
            'created_by' => User::factory()->create()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));

        return WorkOrder::query()->findOrFail($id);
    }

    /**
     * @param  int[]  $departmentIds
     */
    private function makeUser(string $role, array $departmentIds = []): User
    {
        $user = User::factory()->create([
            'current_site_id' => $this->site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $this->site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);
        if ($departmentIds !== []) {
            $user->assignedDepartments()->sync($departmentIds);
        }

        return $user;
    }
}
