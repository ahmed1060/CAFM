<?php

namespace Tests\Feature\Cleanup;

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
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\RolePermissions;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-42 (WO-10): a technician can work in more than one department, so the supervisor
 * screens send `departments: [{id, name}]` beside the old single `specialty` / `title`.
 * Also checks that the dead leftovers (HYG-02) are gone.
 */
class TechnicianDepartmentsTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Department $maintenance;

    private Department $cleaning;

    private Department $plumbing;

    private User $supervisor;

    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-16 10:00:00');
        $this->withHeader('Accept-Language', 'en');

        $company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->maintenance = Department::query()->create(['name' => ['en' => 'Maintenance', 'ar' => 'الصيانة'], 'active' => true, 'company_id' => $company->id]);
        $this->cleaning = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true, 'company_id' => $company->id]);
        $this->plumbing = Department::query()->create(['name' => ['en' => 'Plumbing', 'ar' => 'سباكة'], 'active' => true, 'company_id' => $company->id]);

        $this->supervisor = $this->makeUser(UserRoleEnum::SUPERVISOR, [$this->maintenance->id]);
        // Two departments on the pivot, and an older single department on users.department_id.
        $this->technician = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->maintenance->id, $this->cleaning->id]);
        DB::table('users')->where('id', $this->technician->id)->update(['department_id' => $this->plumbing->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_task_details_lists_every_department_of_each_available_technician(): void
    {
        Sanctum::actingAs($this->supervisor);
        $order = $this->makeOrder();

        $technician = collect($this->getJson("/api/v1/supervisor/task-details/{$order->id}")
            ->assertOk()
            ->json('available_technicians'))
            ->firstWhere('id', $this->technician->id);

        $this->assertNotNull($technician);
        $this->assertSame($this->expectedDepartments(), $technician['departments']);
        $this->assertArrayHasKey('specialty', $technician);
    }

    // CC-36: the pictures a request was raised with are on the app's assign page.
    public function test_task_details_carry_the_pictures_of_the_request(): void
    {
        Sanctum::actingAs($this->supervisor);
        $order = $this->makeOrder();
        $this->assertSame([], $this->getJson("/api/v1/supervisor/task-details/{$order->id}")->assertOk()->json('task.media'));

        $picture = $order->media()->create(['file_url' => 'uploads/leak.jpg', 'uploaded_by' => $this->supervisor->id]);

        $media = $this->getJson("/api/v1/supervisor/task-details/{$order->id}")->assertOk()->json('task.media');
        $this->assertCount(1, $media);
        $this->assertSame($picture->id, $media[0]['id']);
        $this->assertStringEndsWith('uploads/leak.jpg', $media[0]['file_url']);
    }

    public function test_supervisor_tasks_say_which_department_they_belong_to(): void
    {
        Sanctum::actingAs($this->supervisor);
        $order = $this->makeOrder();
        $order->forceFill(['assigned_to' => null, 'department_id' => $this->maintenance->id])->save();
        $department = ['id' => $this->maintenance->id, 'name' => ['en' => 'Maintenance', 'ar' => 'الصيانة']];

        $home = collect($this->getJson('/api/v1/supervisor/home')->assertOk()->json('unassigned_tasks'))->firstWhere('id', $order->id);
        $task = collect($this->getJson('/api/v1/supervisor/tasks')->assertOk()->json('data'))->firstWhere('id', $order->id);

        $this->assertEquals($department, $home['department']);
        $this->assertEquals($department, $task['department']);
        $this->assertEquals($department, $this->getJson("/api/v1/supervisor/task-details/{$order->id}")->assertOk()->json('task.department'));
    }

    public function test_members_list_every_department_of_each_technician(): void
    {
        Sanctum::actingAs($this->supervisor);

        $member = collect($this->getJson('/api/v1/supervisor/members')->assertOk()->json('data'))
            ->firstWhere('id', $this->technician->id);

        $this->assertNotNull($member);
        $this->assertSame($this->expectedDepartments(), $member['departments']);
    }

    public function test_analytics_team_lists_every_department_of_each_technician(): void
    {
        Sanctum::actingAs($this->supervisor);

        $row = collect($this->getJson('/api/v1/supervisor/analytics')->assertOk()->json('team'))
            ->firstWhere('user_id', $this->technician->id);

        $this->assertNotNull($row);
        $this->assertSame($this->expectedDepartments(), $row['departments']);
        $this->assertArrayHasKey('specialty', $row);
    }

    public function test_top_performers_list_every_department_of_each_technician(): void
    {
        Sanctum::actingAs($this->supervisor);
        $this->makeOrder([
            'status' => WorkOrderStatusEnum::CLOSED,
            'assigned_to' => $this->technician->id,
            'completed_at' => now(),
            'target_resolution_at' => now()->addHour(),
        ]);

        $row = collect($this->getJson('/api/v1/supervisor/dashboard')->assertOk()->json('top_performers'))
            ->firstWhere('user_id', $this->technician->id);

        $this->assertNotNull($row);
        $this->assertSame($this->expectedDepartments(), $row['departments']);
    }

    public function test_the_team_is_the_supervisors_own_departments_with_their_work_only(): void
    {
        // The set-up technician works in Maintenance and Cleaning; this one only in Maintenance.
        $mechanic = $this->makeUser(UserRoleEnum::TECHNICIAN, [$this->maintenance->id]);
        $closed = ['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now(), 'target_resolution_at' => now()->addHour()];
        $this->makeOrder(['assigned_to' => $mechanic->id] + $closed);
        $this->makeOrder(['assigned_to' => $this->technician->id] + $closed);
        $this->makeOrder(['assigned_to' => $this->technician->id]);
        $this->makeOrder(['assigned_to' => $this->technician->id, 'department_id' => $this->cleaning->id] + $closed);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, [$this->cleaning->id]));

        $analytics = $this->getJson('/api/v1/supervisor/analytics')->assertOk();
        $this->assertSame([$this->technician->id], collect($analytics->json('team'))->pluck('user_id')->all());
        $this->assertSame(1, $analytics->json('team.0.total_tasks'));
        $this->assertSame(1, $analytics->json('summary.completed_tasks'));

        $members = $this->getJson('/api/v1/supervisor/members')->assertOk();
        $this->assertSame([$this->technician->id], collect($members->json('data'))->pluck('id')->all());
        $this->assertSame(0, $members->json('data.0.active_tasks_count'));

        $dashboard = $this->getJson('/api/v1/supervisor/dashboard')->assertOk();
        $this->assertSame(1, $dashboard->json('team_overview.total_team'));
        $this->assertSame([$this->technician->id], collect($dashboard->json('top_performers'))->pluck('user_id')->all());
        $this->getJson('/api/v1/supervisor/home')->assertOk()->assertJsonPath('team_members_count', 1);
        $this->getJson('/api/v1/supervisor/profile')->assertOk()->assertJsonPath('performance_stats.team_members_count', 1);

        // The Maintenance supervisor has both, with Maintenance's work only.
        Sanctum::actingAs($this->supervisor);
        $team = collect($this->getJson('/api/v1/supervisor/analytics')->assertOk()->json('team'))->pluck('total_tasks', 'user_id');
        $this->assertEquals([$mechanic->id => 1, $this->technician->id => 1], $team->all());
    }

    public function test_a_supervisor_with_no_department_has_no_team(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR));

        $this->getJson('/api/v1/supervisor/members')->assertOk()->assertJsonPath('pagination.total', 0);
        $this->getJson('/api/v1/supervisor/analytics')->assertOk()->assertJsonPath('team', []);
    }

    public function test_the_old_department_is_not_listed_twice(): void
    {
        DB::table('users')->where('id', $this->technician->id)->update(['department_id' => $this->cleaning->id]);
        Sanctum::actingAs($this->supervisor);

        $member = collect($this->getJson('/api/v1/supervisor/members')->assertOk()->json('data'))
            ->firstWhere('id', $this->technician->id);

        $this->assertSame(
            [['id' => $this->maintenance->id, 'name' => 'Maintenance'], ['id' => $this->cleaning->id, 'name' => 'Cleaning']],
            $this->sortById($member['departments'])
        );
    }

    public function test_the_dead_leftovers_are_gone(): void
    {
        $this->assertFalse(class_exists('App\\Enums\\OpenPpmStatusEnum'));
        $this->assertFalse(class_exists('App\\Models\\SiteSlaConfig'));
        $this->assertFalse(class_exists('Database\\Seeders\\SiteSlaConfigSeeder'));
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function expectedDepartments(): array
    {
        return [
            ['id' => $this->maintenance->id, 'name' => 'Maintenance'],
            ['id' => $this->cleaning->id, 'name' => 'Cleaning'],
            ['id' => $this->plumbing->id, 'name' => 'Plumbing'],
        ];
    }

    /**
     * @param  list<array{id: int, name: string}>  $departments
     * @return list<array{id: int, name: string}>
     */
    public function test_technician_home_says_whether_incidents_can_be_reported(): void
    {
        Sanctum::actingAs($this->technician);
        $this->getJson('/api/v1/work-orders/my-assigned/stats')->assertOk()
            ->assertJsonPath('can_report_incidents', true);

        // IC-21: every role can, until the permission is taken from it.
        RolePermissions::revoke(UserRoleEnum::TECHNICIAN, [PermissionEnum::INCIDENTS_CREATE]);
        Sanctum::actingAs($this->technician->fresh());
        $this->getJson('/api/v1/work-orders/my-assigned/stats')->assertOk()
            ->assertJsonPath('can_report_incidents', false);
    }

    private function sortById(array $departments): array
    {
        usort($departments, fn ($a, $b) => $a['id'] <=> $b['id']);

        return $departments;
    }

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
            'created_by' => $this->supervisor->id,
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
        $user->assignedDepartments()->sync($departmentIds);

        return $user;
    }
}
