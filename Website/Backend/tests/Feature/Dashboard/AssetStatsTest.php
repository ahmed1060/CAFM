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

class AssetStatsTest extends TestCase
{
    use RefreshDatabase;

    private function createSite(string $name = 'Site A'): Site
    {
        $company = Company::query()->create([
            'name' => $name.' Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function createUser(string $role, Site $site, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge([
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ], $attrs));

        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([
            $site->id => ['is_primary' => true, 'joined_at' => now()],
        ]);

        return $user;
    }

    private function createAsset(Site $site, int $status, string $serial): Asset
    {
        return Asset::query()->create([
            'serial_number' => $serial,
            'name' => ['en' => $serial, 'ar' => $serial],
            'site_id' => $site->id,
            'status' => $status,
        ]);
    }

    public function test_stats_match_index_total_for_super_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite('Pearl');
        $other = $this->createSite('Other');
        $admin = $this->createUser(UserRoleEnum::SUPER_ADMIN, $site);

        $this->createAsset($site, AssetStatusEnum::OPERATIONAL, 'A-1');
        $this->createAsset($site, AssetStatusEnum::OPERATIONAL, 'A-2');
        $this->createAsset($site, AssetStatusEnum::CRITICAL, 'A-3');
        $this->createAsset($other, AssetStatusEnum::OFFLINE, 'B-1');

        Sanctum::actingAs($admin);

        $indexTotal = $this->getJson('/api/v1/assets?page=1&per_page=10')
            ->assertOk()
            ->json('meta.total');

        $stats = $this->getJson('/api/v1/assets/stats')
            ->assertOk()
            ->json();

        $this->assertSame(4, $indexTotal);
        $this->assertSame(4, $stats['total']);
        $this->assertSame(2, $stats['operational']);
        $this->assertSame(1, $stats['critical']);
        $this->assertSame(1, $stats['offline']);
        $this->assertSame(0, $stats['under_maintenance']);
    }

    public function test_stats_ignore_status_query_so_cards_show_full_breakdown(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::SUPER_ADMIN, $site);

        $this->createAsset($site, AssetStatusEnum::OPERATIONAL, 'A-1');
        $this->createAsset($site, AssetStatusEnum::CRITICAL, 'A-2');
        $this->createAsset($site, AssetStatusEnum::OFFLINE, 'A-3');

        Sanctum::actingAs($admin);

        $stats = $this->getJson('/api/v1/assets/stats?status='.AssetStatusEnum::OPERATIONAL)
            ->assertOk()
            ->json();

        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['operational']);
        $this->assertSame(1, $stats['critical']);
        $this->assertSame(1, $stats['offline']);
    }

    public function test_stats_ignore_invalid_status_values(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $site = $this->createSite();
        $admin = $this->createUser(UserRoleEnum::SUPER_ADMIN, $site);
        $this->createAsset($site, AssetStatusEnum::OPERATIONAL, 'A-1');

        Sanctum::actingAs($admin);

        foreach (['0', 'all', 'All Status'] as $invalid) {
            $this->getJson('/api/v1/assets/stats?status='.urlencode($invalid))
                ->assertOk()
                ->assertJsonPath('total', 1)
                ->assertJsonPath('operational', 1);
        }
    }

    public function test_multi_site_user_stats_include_all_allowed_sites(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $siteA = $this->createSite('A');
        $siteB = $this->createSite('B');

        $manager = $this->createUser(UserRoleEnum::SITE_MANAGER, $siteA);
        $manager->assignedSites()->syncWithoutDetaching([
            $siteB->id => ['is_primary' => false, 'joined_at' => now()],
        ]);
        // Current site empty of assets — old stats used only current_site_id and returned zeros.
        $manager->forceFill(['current_site_id' => $siteA->id])->save();

        $this->createAsset($siteB, AssetStatusEnum::OPERATIONAL, 'B-1');
        $this->createAsset($siteB, AssetStatusEnum::CRITICAL, 'B-2');

        Sanctum::actingAs($manager);

        $indexTotal = $this->getJson('/api/v1/assets?page=1&per_page=10')
            ->assertOk()
            ->json('meta.total');

        $stats = $this->getJson('/api/v1/assets/stats')
            ->assertOk()
            ->json();

        $this->assertSame(2, $indexTotal);
        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['operational']);
        $this->assertSame(1, $stats['critical']);
    }
}
