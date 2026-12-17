<?php

namespace Tests\Feature\Dashboard;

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
use App\Models\Asset;
use App\Models\Company;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\UsesMaintenanceDepartment;
use Tests\TestCase;

class OpenPpmLocationFilterTest extends TestCase
{
    use UsesMaintenanceDepartment;
    use RefreshDatabase;

    /**
     * @return array{site: Site, admin: User, plan: PpmPlan}
     */
    private function createFixture(): array
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Location Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Main', 'ar' => 'Main'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::ADMIN);
        $this->putInMaintenance($site, $admin);
        $admin->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $plan = PpmPlan::query()->create([
            'plan_number' => 'PPM-' . Str::upper(Str::random(6)),
            'name' => ['en' => 'Plan', 'ar' => 'Plan'],
            'frequency' => FrequencyEnum::MONTHLY,
            'status' => PpmPlanStatusEnum::ACTIVE,
            'site_id' => $site->id,
        ]);

        return compact('site', 'admin', 'plan');
    }

    private function createAsset(Site $site, string $locationDetails): Asset
    {
        return Asset::query()->create([
            'serial_number' => 'AST-' . Str::upper(Str::random(6)),
            'name' => ['en' => 'Asset', 'ar' => 'Asset'],
            'site_id' => $site->id,
            'status' => 1,
            'location_details' => $locationDetails,
        ]);
    }

    private function createOpenPpm(Site $site, User $actor, PpmPlan $plan, ?Asset $asset): WorkOrder
    {
        return WorkOrder::query()->create([
            'site_id' => $site->id,
            'ppm_plan_id' => $plan->id,
            'ppm_due_date' => now()->toDateString(),
            'asset_id' => $asset?->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Open PPM',
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => $actor->id,
            'wo_number' => 'WO-' . Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::PPM,
        ]);
    }

    public function test_location_filter_matches_asset_location_details(): void
    {
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $basementAsset = $this->createAsset($fixture['site'], 'Basement pump room - line 1');
        $lobbyAsset = $this->createAsset($fixture['site'], 'Main lobby - near exit A');

        $basementPpm = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], $basementAsset);
        $lobbyPpm = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], $lobbyAsset);
        $noAssetPpm = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], null);

        $response = $this->getJson('/api/v1/open-ppms?location=' . urlencode('pump room'));
        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($basementPpm->id, $ids);
        $this->assertNotContains($lobbyPpm->id, $ids);
        $this->assertNotContains($noAssetPpm->id, $ids);
    }

    public function test_search_key_also_matches_asset_location_details(): void
    {
        $fixture = $this->createFixture();
        Sanctum::actingAs($fixture['admin']);

        $asset = $this->createAsset($fixture['site'], 'Tower B - core lobby');
        $match = $this->createOpenPpm($fixture['site'], $fixture['admin'], $fixture['plan'], $asset);
        $other = $this->createOpenPpm(
            $fixture['site'],
            $fixture['admin'],
            $fixture['plan'],
            $this->createAsset($fixture['site'], 'Roof HVAC')
        );

        $response = $this->getJson('/api/v1/open-ppms?search_key=' . urlencode('core lobby'));
        $response->assertOk();

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertContains($match->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }
}
