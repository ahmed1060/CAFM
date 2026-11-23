<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Building;
use App\Models\Company;
use App\Models\Floor;
use App\Models\Site;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UnitTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{site: Site, building: Building, floor: Floor, admin: User}
     */
    private function createLocationFixture(): array
    {
        $company = Company::query()->create([
            'name' => 'Test Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $building = Building::query()->create([
            'site_id' => $site->id,
            'name' => ['en' => 'Tower', 'ar' => 'Tower'],
        ]);

        $floor = Floor::query()->create([
            'building_id' => $building->id,
            'name' => ['en' => 'Floor 1', 'ar' => 'Floor 1'],
        ]);

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);

        return compact('site', 'building', 'floor', 'admin');
    }

    public function test_can_create_unit_on_floor(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createLocationFixture();
        Sanctum::actingAs($fixture['admin']);

        $response = $this->postJson('/api/v1/units', [
            'site_id' => $fixture['site']->id,
            'building_id' => $fixture['building']->id,
            'floor_id' => $fixture['floor']->id,
            'name' => ['en' => 'Shop 12', 'ar' => 'محل 12'],
            'unit_code' => 'S12',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.floor_id', $fixture['floor']->id);
        $response->assertJsonPath('data.building_id', $fixture['building']->id);
        $this->assertDatabaseHas('units', [
            'building_id' => $fixture['building']->id,
            'floor_id' => $fixture['floor']->id,
            'unit_code' => 'S12',
        ]);
    }

    public function test_can_create_building_level_unit_without_floor(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createLocationFixture();
        Sanctum::actingAs($fixture['admin']);

        $response = $this->postJson('/api/v1/units', [
            'site_id' => $fixture['site']->id,
            'building_id' => $fixture['building']->id,
            'name' => ['en' => 'Lobby Kiosk', 'ar' => 'كشك'],
            'unit_code' => 'LK1',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.floor_id', null);

        $this->assertDatabaseHas('units', [
            'building_id' => $fixture['building']->id,
            'floor_id' => null,
            'unit_code' => 'LK1',
        ]);
    }

    public function test_building_units_endpoint_filters_by_floor_and_building_level(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createLocationFixture();
        Sanctum::actingAs($fixture['admin']);

        $floorUnit = Unit::query()->create([
            'site_id' => $fixture['site']->id,
            'building_id' => $fixture['building']->id,
            'floor_id' => $fixture['floor']->id,
            'name' => ['en' => 'On Floor', 'ar' => 'On Floor'],
        ]);

        $buildingUnit = Unit::query()->create([
            'site_id' => $fixture['site']->id,
            'building_id' => $fixture['building']->id,
            'floor_id' => null,
            'name' => ['en' => 'Building Only', 'ar' => 'Building Only'],
        ]);

        $floorResponse = $this->getJson('/api/v1/buildings/'.$fixture['building']->id.'/units?floor_id='.$fixture['floor']->id);
        $floorResponse->assertOk();
        $floorIds = collect($floorResponse->json('data'))->pluck('id')->all();
        $this->assertSame([$floorUnit->id], $floorIds);

        $buildingLevelResponse = $this->getJson('/api/v1/buildings/'.$fixture['building']->id.'/units?building_level_only=1');
        $buildingLevelResponse->assertOk();
        $buildingLevelIds = collect($buildingLevelResponse->json('data'))->pluck('id')->all();
        $this->assertSame([$buildingUnit->id], $buildingLevelIds);
    }

    public function test_rejects_floor_that_does_not_belong_to_building(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $fixture = $this->createLocationFixture();

        $otherBuilding = Building::query()->create([
            'site_id' => $fixture['site']->id,
            'name' => ['en' => 'Other', 'ar' => 'Other'],
        ]);

        Sanctum::actingAs($fixture['admin']);

        $response = $this->postJson('/api/v1/units', [
            'site_id' => $fixture['site']->id,
            'building_id' => $otherBuilding->id,
            'floor_id' => $fixture['floor']->id,
            'name' => ['en' => 'Bad Unit', 'ar' => 'Bad Unit'],
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['floor_id']);
    }
}
