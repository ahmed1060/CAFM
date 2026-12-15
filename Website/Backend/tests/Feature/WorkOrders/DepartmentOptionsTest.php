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
 * P1-19 (WO-03, FRM-02, D5, contract C2): client users load request departments
 * and a request with no department lands in Maintenance.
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
        $this->cleaning = Department::query()->create(['name' => ['en' => 'Cleaning', 'ar' => 'نظافة'], 'active' => true]);
        $this->maintenance = Department::query()->create(['name' => ['en' => 'Maintenance', 'ar' => 'الصيانة'], 'active' => true]);
        $this->retired = Department::query()->create(['name' => ['en' => 'Old', 'ar' => 'قديم'], 'active' => false]);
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
        $this->assertSame(['id', 'name', 'categories'], array_keys($maintenance));

        // The full department list stays behind departments.view_list.
        $this->getJson('/api/v1/departments')->assertForbidden();
    }

    public function test_roles_that_cannot_create_a_request_get_403(): void
    {
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN));

        $this->getJson('/api/v1/departments/options')->assertForbidden();
    }

    public function test_client_request_without_department_lands_in_maintenance(): void
    {
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER);
        Sanctum::actingAs($client);

        $this->postJson('/api/v1/corrective-work-orders', $this->payload())
            ->assertSuccessful()
            ->assertJsonPath('data.department_id', $this->maintenance->id);

        $this->assertSame(
            $this->maintenance->id,
            (int) WorkOrder::query()->where('reported_by', $client->id)->value('department_id')
        );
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
