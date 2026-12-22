<?php

namespace Tests\Feature\WorkOrders;

use App\Enums\CompanyTypeEnum;
use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * P1-19 (WO-03, FRM-02, contract C2): client users load request departments and must
 * choose one when they create a request (owner decision 2026-12-15).
 */
class DepartmentOptionsTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private Department $maintenance;

    private Department $cleaning;

    private Department $retired;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create(['name' => 'Hemaiah', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $this->cleaning = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true, 'company_id' => $company->id]);
        $this->maintenance = Department::query()->create(['name' => ['en' => 'Maintenance', 'ar' => 'الصيانة'], 'active' => true, 'company_id' => $company->id]);
        $this->retired = Department::query()->create(['name' => ['en' => 'Old', 'ar' => 'قديم'], 'active' => false, 'company_id' => $company->id]);
    }

    public function test_client_user_loads_department_options(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER));

        $response = $this->getJson('/api/v1/departments/options')->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($this->maintenance->id, $ids);
        $this->assertContains($this->cleaning->id, $ids);
        $this->assertNotContains($this->retired->id, $ids);

        $maintenance = collect($response->json('data'))->firstWhere('id', $this->maintenance->id);
        $this->assertEquals(['en' => 'Maintenance', 'ar' => 'الصيانة'], $maintenance['name']);
        $this->assertSame([], $maintenance['categories']);
        $this->assertSame(['id', 'name', 'code', 'service_class', 'categories'], array_keys($maintenance));

        // The full department list stays behind departments.view_list.
        $this->getJson('/api/v1/departments')->assertForbidden();
    }

    public function test_roles_that_cannot_create_a_request_get_403(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN));

        $this->getJson('/api/v1/departments/options')->assertForbidden();
    }

    public function test_client_request_without_department_is_rejected(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER));

        // P1-31 (D1): an old app's service_type counts as a choice, so leave it out here.
        $this->postJson('/api/v1/corrective-work-orders', array_diff_key($this->payload(), ['service_type' => 0, 'maintenance_category' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');
        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->retired->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('department_id');

        $this->assertSame(0, WorkOrder::query()->count());
    }

    public function test_a_chosen_department_is_kept(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER));

        $this->postJson('/api/v1/corrective-work-orders', $this->payload(['department_id' => $this->cleaning->id]))
            ->assertSuccessful()
            ->assertJsonPath('data.department_id', $this->cleaning->id);
    }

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
