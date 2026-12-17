<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetQrScanProximityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{site: Site, technician: User, asset: Asset}
     */
    private function createFixture(int $radiusMeters = 100): array
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'QR Proximity Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Tala', 'ar' => 'طالا'],
            'status' => SiteStatusEnum::ACTIVE,
            'latitude' => 30.0444200,
            'longitude' => 31.2357120,
            'qr_scan_radius_meters' => $radiusMeters,
        ]);

        $technician = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        $technician->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        $asset = Asset::query()->create([
            'serial_number' => 'QR-ASSET-001',
            'name' => ['en' => 'Pump', 'ar' => 'مضخة'],
            'site_id' => $site->id,
            'status' => AssetStatusEnum::OPERATIONAL,
        ]);

        return compact('site', 'technician', 'asset');
    }

    public function test_scan_rejected_when_outside_site_radius(): void
    {
        $fixture = $this->createFixture(100);
        Sanctum::actingAs($fixture['technician']);

        // ~222m north of the site — outside 100m radius
        $this->postJson('/api/v1/assets/scan-qr', [
            'asset_id' => $fixture['asset']->id,
            'latitude' => 30.0464200,
            'longitude' => 31.2357120,
        ])
            ->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'You are not near the site location.');
    }

    public function test_a_failed_scan_is_logged_without_the_location(): void
    {
        $fixture = $this->createFixture(100);
        Sanctum::actingAs($fixture['technician']);
        \Illuminate\Support\Facades\Log::spy();

        $this->postJson('/api/v1/assets/scan-qr', [
            'asset_id' => $fixture['asset']->id,
            'latitude' => 30.0464200,
            'longitude' => 31.2357120,
        ])->assertOk()->assertJsonPath('success', false);

        // P1-37 (BE-23): the technician's location never goes into the log.
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message, $context = []) => str_starts_with($message, 'Asset QR scan')
                && ($context['has_location'] ?? null) === true
                && ! array_key_exists('latitude', $context)
                && ! array_key_exists('longitude', $context));
    }

    public function test_scan_allowed_when_inside_larger_site_radius(): void
    {
        $fixture = $this->createFixture(500);
        Sanctum::actingAs($fixture['technician']);

        // Same ~222m offset — allowed when site radius is 500m
        $this->postJson('/api/v1/assets/scan-qr', [
            'asset_id' => $fixture['asset']->id,
            'latitude' => 30.0464200,
            'longitude' => 31.2357120,
        ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_site_resource_exposes_qr_scan_radius_meters(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $company = Company::query()->create([
            'name' => 'Site Radius Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site', 'ar' => 'موقع'],
            'status' => SiteStatusEnum::ACTIVE,
            'qr_scan_radius_meters' => 250,
        ]);

        $admin = User::factory()->create([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/sites/' . $site->id)
            ->assertOk()
            ->assertJsonPath('data.qr_scan_radius_meters', 250);
    }
}
