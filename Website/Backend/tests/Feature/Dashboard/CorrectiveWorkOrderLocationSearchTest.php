<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Building;
use App\Models\Company;
use App\Models\Department;
use App\Models\Floor;
use App\Models\Site;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Support\WorkOrderLocationSearch;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CorrectiveWorkOrderLocationSearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{site: Site, building: Building, unit: Unit, otherBuilding: Building, otherUnit: Unit, admin: User}
     */
    private function createFixture(): array
    {
        $company = Company::query()->create([
            'name' => 'Hemaiah',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'جاردينيا'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $building = Building::query()->create([
            'site_id' => $site->id,
            'name' => ['en' => 'Building 312', 'ar' => 'مبنى 312'],
        ]);

        $floor = Floor::query()->create([
            'building_id' => $building->id,
            'name' => ['en' => 'Floor 1', 'ar' => 'الدور 1'],
        ]);

        $unit = Unit::query()->create([
            'site_id' => $site->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'name' => ['en' => 'Unit 25', 'ar' => 'وحدة 25'],
            'unit_code' => '25',
        ]);

        $otherBuilding = Building::query()->create([
            'site_id' => $site->id,
            'name' => ['en' => 'Building 999', 'ar' => 'مبنى 999'],
        ]);

        $otherFloor = Floor::query()->create([
            'building_id' => $otherBuilding->id,
            'name' => ['en' => 'Floor 2', 'ar' => 'الدور 2'],
        ]);

        $otherUnit = Unit::query()->create([
            'site_id' => $site->id,
            'building_id' => $otherBuilding->id,
            'floor_id' => $otherFloor->id,
            'name' => ['en' => 'Unit 80', 'ar' => 'وحدة 80'],
            'unit_code' => '80',
        ]);

        // P1-32: a company admin sees only their own departments' orders.
        $department = Department::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Maintenance', 'ar' => 'صيانة'],
            'active' => true,
        ]);

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'department_id' => $department->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $admin->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return compact('site', 'building', 'unit', 'otherBuilding', 'otherUnit', 'admin');
    }

    private function createCorrective(User $user, Site $site, ?Building $building, ?Unit $unit, string $description): WorkOrder
    {
        return WorkOrder::query()->create([
            'site_id' => $site->id,
            'department_id' => $user->department_id,
            'building_id' => $building?->id,
            'floor_id' => $unit?->floor_id,
            'unit_id' => $unit?->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => $description,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $user->id,
            'reported_by' => $user->id,
            'assigned_to' => null,
            'wo_number' => 'WO-' . Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ]);
    }

    public function test_index_filters_by_building_and_unit(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $match = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['building'],
            $fixture['unit'],
            'Matched corrective'
        );
        $other = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['otherBuilding'],
            $fixture['otherUnit'],
            'Other corrective'
        );

        $byBuilding = $this->getJson('/api/v1/corrective-work-orders?building_id=' . $fixture['building']->id);
        $byBuilding->assertOk();
        $buildingIds = collect($byBuilding->json('data'))->pluck('id')->all();
        $this->assertContains($match->id, $buildingIds);
        $this->assertNotContains($other->id, $buildingIds);

        $byUnit = $this->getJson('/api/v1/corrective-work-orders?unit_id=' . $fixture['unit']->id);
        $byUnit->assertOk();
        $unitIds = collect($byUnit->json('data'))->pluck('id')->all();
        $this->assertContains($match->id, $unitIds);
        $this->assertNotContains($other->id, $unitIds);
    }

    public function test_index_searches_by_unit_building_site_location_key(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $match = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['building'],
            $fixture['unit'],
            'AC not cooling'
        );
        $other = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['otherBuilding'],
            $fixture['otherUnit'],
            'Lighting issue'
        );

        $response = $this->getJson('/api/v1/corrective-work-orders?search_key=' . urlencode('25-Building 312-Gardenia'));
        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($match->id, $ids);
        $this->assertNotContains($other->id, $ids);

        $row = collect($response->json('data'))->firstWhere('id', $match->id);
        $this->assertSame('25-Building 312-Gardenia', $row['location_key']);
        $this->assertSame($fixture['building']->id, $row['building_id']);
        $this->assertSame($fixture['unit']->id, $row['unit_id']);
    }

    public function test_index_searches_flexible_location_separators_and_partial_terms(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $match = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['building'],
            $fixture['unit'],
            'Leak'
        );
        $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['otherBuilding'],
            $fixture['otherUnit'],
            'Noise'
        );

        $slash = $this->getJson('/api/v1/corrective-work-orders?search_key=' . urlencode('25 / Building 312 / Gardenia'));
        $slash->assertOk();
        $this->assertContains($match->id, collect($slash->json('data'))->pluck('id')->all());

        $partial = $this->getJson('/api/v1/corrective-work-orders?search_key=Gardenia');
        $partial->assertOk();
        $this->assertContains($match->id, collect($partial->json('data'))->pluck('id')->all());
    }

    public function test_index_location_search_is_case_insensitive(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $match = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['building'],
            $fixture['unit'],
            'AC not cooling'
        );
        $other = $this->createCorrective(
            $fixture['admin'],
            $fixture['site'],
            $fixture['otherBuilding'],
            $fixture['otherUnit'],
            'Lighting issue'
        );

        $upper = $this->getJson('/api/v1/corrective-work-orders?search_key=' . urlencode('25-BUILDING 312-GARDENIA'));
        $upper->assertOk();
        $upperIds = collect($upper->json('data'))->pluck('id')->all();
        $this->assertContains($match->id, $upperIds);
        $this->assertNotContains($other->id, $upperIds);

        $lowerProject = $this->getJson('/api/v1/corrective-work-orders?search_key=gardenia');
        $lowerProject->assertOk();
        $this->assertContains($match->id, collect($lowerProject->json('data'))->pluck('id')->all());

        $upperProject = $this->getJson('/api/v1/corrective-work-orders?search_key=GARDENIA');
        $upperProject->assertOk();
        $this->assertContains($match->id, collect($upperProject->json('data'))->pluck('id')->all());
    }

    public function test_parse_location_path_keeps_hyphenated_building_name(): void
    {
        $path = WorkOrderLocationSearch::parseLocationPath('25-Building-A-Wing-Gardenia');

        $this->assertSame([
            'unit' => '25',
            'building' => 'Building-A-Wing',
            'site' => 'Gardenia',
        ], $path);
    }
}
