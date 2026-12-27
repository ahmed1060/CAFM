<?php

namespace Tests\Feature\Departments;

use App\Enums\CompanyTypeEnum;
use App\Enums\FrequencyEnum;
use App\Enums\MaintenanceCategoryEnum;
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
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-30 (WO-06, decision D2): every department belongs to one company. Company A cannot see,
 * use or edit company B's departments, and the migration gives every company its own copy.
 */
class DepartmentCompanyTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;

    private Company $companyB;

    private Site $siteA;

    private Site $siteB;

    private Department $plumbingA;

    private Department $plumbingB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->companyA = Company::query()->create(['name' => 'A', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->companyB = Company::query()->create(['name' => 'B', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->siteA = $this->site($this->companyA);
        $this->siteB = $this->site($this->companyB);
        $this->plumbingA = $this->department($this->companyA, 'Plumbing');
        $this->plumbingB = $this->department($this->companyB, 'Plumbing');
    }

    public function test_a_company_admin_sees_and_manages_only_their_own_departments(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::ADMIN, $this->siteA));

        $ids = collect($this->getJson('/api/v1/departments?per_page=100')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($this->plumbingA->id));
        $this->assertFalse($ids->contains($this->plumbingB->id));

        $this->getJson("/api/v1/departments/{$this->plumbingA->id}")->assertOk()
            ->assertJsonPath('data.company_id', $this->companyA->id);
        $this->getJson("/api/v1/departments/{$this->plumbingB->id}")->assertNotFound();
        $this->putJson("/api/v1/departments/{$this->plumbingB->id}", ['name' => ['en' => 'X', 'ar' => 'X']])->assertNotFound();
        $this->deleteJson("/api/v1/departments/{$this->plumbingB->id}")->assertNotFound();
        $this->assertSame('Plumbing', $this->plumbingB->fresh()->getTranslation('name', 'en'));

        $this->putJson("/api/v1/departments/{$this->plumbingA->id}", ['name' => ['en' => 'Pipes', 'ar' => 'مواسير']])->assertOk();
        $this->putJson("/api/v1/departments/{$this->plumbingA->id}", ['company_id' => $this->companyB->id])
            ->assertStatus(422)->assertJsonValidationErrors('company_id');
        $this->assertSame($this->companyA->id, (int) $this->plumbingA->fresh()->company_id);
    }

    public function test_a_company_admin_adds_departments_to_their_own_company_only(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::ADMIN, $this->siteA));
        $name = ['name' => ['en' => 'Electrical', 'ar' => 'كهرباء']];

        $id = $this->postJson('/api/v1/departments', $name)->assertSuccessful()->json('data.id');
        $this->assertSame($this->companyA->id, (int) Department::query()->findOrFail($id)->company_id);

        $this->postJson('/api/v1/departments', $name + ['company_id' => $this->companyB->id])
            ->assertStatus(422)->assertJsonValidationErrors('company_id');
    }

    public function test_the_super_admin_must_choose_the_company(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));
        $name = ['name' => ['en' => 'Electrical', 'ar' => 'كهرباء']];

        $this->postJson('/api/v1/departments', $name)->assertStatus(422)->assertJsonValidationErrors('company_id');
        $id = $this->postJson('/api/v1/departments', $name + ['company_id' => $this->companyB->id])->assertSuccessful()->json('data.id');
        $this->assertSame($this->companyB->id, (int) Department::query()->findOrFail($id)->company_id);

        $ids = collect($this->getJson('/api/v1/departments?per_page=100')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($this->plumbingA->id));
        $this->assertTrue($ids->contains($this->plumbingB->id));
    }

    public function test_request_options_list_only_the_active_departments_of_the_users_company(): void
    {
        $retired = $this->department($this->companyA, 'Old', false);
        Sanctum::actingAs($this->member(UserRoleEnum::CLIENT_USER, $this->siteA));

        $ids = collect($this->getJson('/api/v1/departments/options')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($this->plumbingA->id));
        $this->assertFalse($ids->contains($this->plumbingB->id));
        $this->assertFalse($ids->contains($retired->id));
    }

    public function test_a_request_cannot_use_another_companys_department(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::CLIENT_USER, $this->siteA));

        $this->postJson('/api/v1/corrective-work-orders', $this->requestPayload($this->plumbingB->id))
            ->assertStatus(422)->assertJsonValidationErrors('department_id');
        $this->postJson('/api/v1/corrective-work-orders', $this->requestPayload($this->plumbingA->id))
            ->assertSuccessful()->assertJsonPath('data.department_id', $this->plumbingA->id);
    }

    public function test_an_edit_cannot_move_a_request_to_another_companys_department(): void
    {
        $orderId = $this->makeOrder($this->siteA, $this->plumbingA);
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));

        $this->putJson("/api/v1/corrective-work-orders/{$orderId}", ['department_id' => $this->plumbingB->id])
            ->assertStatus(422)->assertJsonValidationErrors('department_id');
        // A move to another company's site needs a department of that company.
        $this->putJson("/api/v1/corrective-work-orders/{$orderId}", ['site_id' => $this->siteB->id])
            ->assertStatus(422)->assertJsonValidationErrors('department_id');

        $this->assertSame($this->plumbingA->id, (int) DB::table('work_orders')->where('id', $orderId)->value('department_id'));
    }

    public function test_staff_cannot_be_given_another_companys_department(): void
    {
        $admin = $this->member(UserRoleEnum::ADMIN, $this->siteA);
        $admin->givePermissionTo(['users.create', 'users.edit']);
        Sanctum::actingAs($admin);

        $payload = [
            'first_name' => 'New', 'last_name' => 'Tech', 'email' => 'tech@example.test',
            'password' => 'test-password', 'role' => UserRoleEnum::TECHNICIAN,
            'company_id' => $this->companyA->id, 'site_ids' => [$this->siteA->id],
        ];
        $this->postJson('/api/v1/users', $payload + ['department_ids' => [$this->plumbingB->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids.0');

        $technician = $this->member(UserRoleEnum::TECHNICIAN, $this->siteA, [$this->plumbingA->id]);
        $this->postJson("/api/v1/users/{$technician->id}/assign-departments", ['department_ids' => [$this->plumbingB->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids.0');
        $this->assertSame([$this->plumbingA->id], $technician->fresh()->getAssignedDepartmentIds());
    }

    public function test_a_users_departments_must_be_offered_at_their_sites(): void
    {
        $siteA2 = $this->site($this->companyA);
        $cleaning = $this->department($this->companyA, 'Cleaning');
        $this->plumbingA->sites()->sync([$this->siteA->id]);
        $cleaning->sites()->sync([$this->siteA->id, $siteA2->id]);
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));

        $payload = fn (string $email) => [
            'first_name' => 'New', 'last_name' => 'Tech', 'email' => $email,
            'password' => 'test-password', 'role' => UserRoleEnum::TECHNICIAN, 'company_id' => $this->companyA->id,
        ];
        $this->postJson('/api/v1/users', $payload('one@example.test') + ['site_ids' => [$siteA2->id], 'department_ids' => [$this->plumbingA->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');
        $id = $this->postJson('/api/v1/users', $payload('two@example.test') + ['site_ids' => [$siteA2->id], 'department_ids' => [$cleaning->id]])
            ->assertSuccessful()->json('data.id');

        // The edit and the "assign departments" call follow the same rule.
        $this->putJson("/api/v1/users/{$id}", ['department_ids' => [$cleaning->id, $this->plumbingA->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');
        $this->postJson("/api/v1/users/{$id}/assign-departments", ['department_ids' => [$this->plumbingA->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');
        $this->assertSame([$cleaning->id], User::query()->findOrFail($id)->getAssignedDepartmentIds());
    }

    public function test_moving_a_user_to_other_sites_checks_the_departments_they_keep(): void
    {
        $siteA2 = $this->site($this->companyA);
        $cleaning = $this->department($this->companyA, 'Cleaning');
        $this->plumbingA->sites()->sync([$this->siteA->id]);
        $cleaning->sites()->sync([$this->siteA->id, $siteA2->id]);
        $technician = $this->member(UserRoleEnum::TECHNICIAN, $this->siteA, [$this->plumbingA->id, $cleaning->id]);
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));
        $url = "/api/v1/users/{$technician->id}";

        $this->putJson($url, ['site_ids' => [$siteA2->id]])->assertStatus(422)->assertJsonValidationErrors('department_ids');
        // Another company's site can't be reached with the old company's department.
        $this->putJson($url, ['company_id' => $this->companyB->id, 'site_ids' => [$this->siteB->id]])
            ->assertStatus(422)->assertJsonValidationErrors('department_ids');
        $this->putJson($url, ['site_ids' => [$siteA2->id], 'department_ids' => [$cleaning->id]])->assertOk();
        $this->assertSame([$cleaning->id], $technician->fresh()->getAssignedDepartmentIds());
    }

    public function test_a_department_the_site_stopped_offering_does_not_block_other_edits(): void
    {
        $technician = $this->member(UserRoleEnum::TECHNICIAN, $this->siteA, [$this->plumbingA->id]);
        $this->plumbingA->sites()->sync([]);
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));

        $this->putJson("/api/v1/users/{$technician->id}", [
            'last_name' => 'Renamed', 'site_ids' => [$this->siteA->id], 'department_ids' => [$this->plumbingA->id],
        ])->assertOk();
        $this->assertSame('Renamed', $technician->fresh()->last_name);
        $this->assertSame([$this->plumbingA->id], $technician->fresh()->getAssignedDepartmentIds());
    }

    public function test_the_list_carries_each_departments_sites_and_request_categories(): void
    {
        $siteA2 = $this->site($this->companyA);
        $this->plumbingA->sites()->sync([$siteA2->id]);
        $this->plumbingA->categories()->create(['name' => ['en' => 'Leaks', 'ar' => 'تسريبات']]);
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));

        $rows = collect($this->getJson('/api/v1/departments?per_page=100')->assertOk()->json('data'))->keyBy('id');
        $this->assertSame([$siteA2->id], $rows[$this->plumbingA->id]['site_ids']);
        $this->assertContains('Leaks', array_column(array_column($rows[$this->plumbingA->id]['categories'], 'name'), 'en'));
        $this->assertSame([$this->siteB->id], $rows[$this->plumbingB->id]['site_ids']);
    }

    public function test_reports_cannot_filter_by_another_companys_department(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::ADMIN, $this->siteA));

        $this->getJson('/api/v1/reports/analytics?department_id='.$this->plumbingB->id)->assertStatus(422);
        $response = $this->getJson('/api/v1/reports/analytics?department_id='.$this->plumbingA->id)->assertOk();
        $available = collect($response->json('filters.available_departments'))->pluck('id');
        $this->assertTrue($available->contains($this->plumbingA->id));
        $this->assertFalse($available->contains($this->plumbingB->id));
    }

    public function test_a_new_company_gets_its_own_maintenance_department(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));

        $id = $this->postJson('/api/v1/companies', ['name' => 'C', 'type' => CompanyTypeEnum::CORPORATION])
            ->assertSuccessful()->json('data.id');

        $this->assertTrue(Department::query()->where('company_id', $id)
            ->where('name->en', 'Maintenance')->where('active', true)->exists());
    }

    public function test_the_migration_gives_every_company_its_own_copy_of_each_department(): void
    {
        $siteA2 = $this->site($this->companyA);
        $shared = $this->legacyDepartment('Cleaning');
        $old = $this->legacyDepartment('Old', deleted: true);
        $orderA = $this->makeOrder($this->siteA, $shared);
        $orderB = $this->makeOrder($this->siteB, $shared);
        $orderOld = $this->makeOrder($this->siteB, $old);
        $techA = $this->member(UserRoleEnum::TECHNICIAN, $siteA2, [$shared->id]);
        $techB = $this->member(UserRoleEnum::TECHNICIAN, $this->siteB, [$shared->id]);
        DB::table('users')->whereIn('id', [$techA->id, $techB->id])->update(['department_id' => $shared->id]);

        $migration = require database_path('migrations/2026_12_17_100100_add_company_to_departments.php');
        $migration->up();

        $copies = DB::table('departments')->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(name, '$.en')) = 'Cleaning'")
            ->pluck('id', 'company_id');
        $this->assertEqualsCanonicalizing([$this->companyA->id, $this->companyB->id], $copies->keys()->all());
        $this->assertSame(0, Department::withTrashed()->whereNull('company_id')->count());

        $this->assertSame($copies[$this->companyA->id], (int) DB::table('work_orders')->where('id', $orderA)->value('department_id'));
        $this->assertSame($copies[$this->companyB->id], (int) DB::table('work_orders')->where('id', $orderB)->value('department_id'));
        $this->assertSame([$copies[$this->companyA->id]], $techA->fresh()->getAssignedDepartmentIds());
        $this->assertSame([$copies[$this->companyB->id]], $techB->fresh()->getAssignedDepartmentIds());
        $this->assertSame($copies[$this->companyB->id], (int) DB::table('users')->where('id', $techB->id)->value('department_id'));

        // A deleted department goes only to the companies that still use it.
        $oldCopies = Department::withTrashed()->where('name->en', 'Old')->get();
        $this->assertCount(1, $oldCopies);
        $this->assertSame($this->companyB->id, (int) $oldCopies->first()->company_id);
        $this->assertSame($oldCopies->first()->id, (int) DB::table('work_orders')->where('id', $orderOld)->value('department_id'));

        // Every record keeps a department of its own company.
        $this->assertSame(0, DB::table('work_orders')
            ->join('sites', 'sites.id', '=', 'work_orders.site_id')
            ->join('departments', 'departments.id', '=', 'work_orders.department_id')
            ->whereColumn('departments.company_id', '!=', 'sites.company_id')->count());

        // Running it again changes nothing.
        $before = DB::table('departments')->count();
        $migration->up();
        $this->assertSame($before, DB::table('departments')->count());
    }

    public function test_company_admins_hold_the_department_permissions(): void
    {
        $admin = $this->member(UserRoleEnum::ADMIN, $this->siteA);

        foreach (['departments.view_details', 'departments.create', 'departments.edit', 'departments.delete'] as $permission) {
            $this->assertTrue($admin->hasPermissionTo($permission), $permission);
        }
    }

    public function test_the_list_counts_everyone_in_a_department_and_leaves_out_deleted_companies(): void
    {
        $this->member(UserRoleEnum::TECHNICIAN, $this->siteA, [$this->plumbingA->id]);
        $both = $this->member(UserRoleEnum::TECHNICIAN, $this->siteA, [$this->plumbingA->id]);
        $both->forceFill(['department_id' => $this->plumbingA->id])->save();
        $legacyOnly = $this->member(UserRoleEnum::TECHNICIAN, $this->siteA);
        $legacyOnly->forceFill(['department_id' => $this->plumbingA->id])->save();
        $this->companyB->delete();

        Sanctum::actingAs($this->member(UserRoleEnum::SUPER_ADMIN, $this->siteA));
        $rows = collect($this->getJson('/api/v1/departments?per_page=100')->assertOk()->json('data'))->keyBy('id');

        $this->assertSame(3, $rows[$this->plumbingA->id]['users_count']);
        $this->assertFalse($rows->has($this->plumbingB->id));
    }

    public function test_a_department_with_open_work_or_plans_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->member(UserRoleEnum::ADMIN, $this->siteA));
        $url = "/api/v1/departments/{$this->plumbingA->id}";
        $orderId = $this->makeOrder($this->siteA, $this->plumbingA);

        $this->deleteJson($url)->assertStatus(422)->assertJsonValidationErrors('department');
        $this->assertNotSoftDeleted('departments', ['id' => $this->plumbingA->id]);

        // Closed work is history and doesn't hold it; a plan that still runs does.
        DB::table('work_orders')->where('id', $orderId)->update(['status' => WorkOrderStatusEnum::CLOSED]);
        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-9001',
            'site_id' => $this->siteA->id,
            'department_id' => $this->plumbingA->id,
            'name' => ['en' => 'Monthly', 'ar' => 'شهري'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'start_date' => '2026-12-17',
        ]);
        $this->deleteJson($url)->assertStatus(422)->assertJsonValidationErrors('department');

        $plan->update(['status' => PpmPlanStatusEnum::COMPLETED]);
        $this->deleteJson($url)->assertOk();
        $this->assertSoftDeleted('departments', ['id' => $this->plumbingA->id]);
    }

    private function site(Company $company): Site
    {
        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site '.$company->name, 'ar' => 'Site '.$company->name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function department(Company $company, string $name, bool $active = true): Department
    {
        return Department::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'active' => $active,
        ]);
    }

    /** A department from before P1-30, with no company. */
    private function legacyDepartment(string $name, bool $deleted = false): Department
    {
        $department = Department::query()->create(['name' => ['en' => $name, 'ar' => $name], 'active' => true]);
        if ($deleted) {
            $department->delete();
        }

        return $department;
    }

    /**
     * @param  int[]  $departmentIds
     */
    private function member(string $role, Site $site, array $departmentIds = []): User
    {
        $user = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
        if ($departmentIds !== []) {
            $user->assignedDepartments()->sync($departmentIds);
        }

        return $user;
    }

    private function makeOrder(Site $site, Department $department): int
    {
        return DB::table('work_orders')->insertGetId([
            'wo_number' => 'CWO-'.random_int(100000, 999999),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => $site->id,
            'department_id' => $department->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => MaintenanceCategoryEnum::CIVIL,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'description' => 'Leak',
            'created_by' => User::factory()->create()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function requestPayload(int $departmentId): array
    {
        return [
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'maintenance_category' => MaintenanceCategoryEnum::CIVIL,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak in bathroom',
            'department_id' => $departmentId,
        ];
    }
}
