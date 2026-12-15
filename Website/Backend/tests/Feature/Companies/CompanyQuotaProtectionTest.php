<?php

namespace Tests\Feature\Companies;

use App\Enums\CompanyTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * SEC-12: a company's own admin can't raise its licence limits.
 */
class CompanyQuotaProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_cannot_change_their_own_limits(): void
    {
        [$company, $site] = $this->company();
        $admin = $this->user(UserRoleEnum::ADMIN, $site, $company);
        // Any non-super-admin who may edit company settings (e.g. a company admin given that permission).
        Permission::findOrCreate(PermissionEnum::COMPANIES_CONFIGURE_SETTINGS, 'web');
        $admin->givePermissionTo(PermissionEnum::COMPANIES_CONFIGURE_SETTINGS);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/companies/'.$company->id, [
            'name' => 'Renamed by admin',
            'max_users' => 100000,
            'max_sites' => 1000,
            'max_assets' => 1000000,
        ])->assertOk();

        $company->refresh();
        $this->assertSame('Renamed by admin', $company->name);
        $this->assertSame(5, (int) $company->max_users);
        $this->assertSame(2, (int) $company->max_sites);
        $this->assertSame(50, (int) $company->max_assets);
    }

    public function test_super_admin_still_sets_the_limits(): void
    {
        [$company, $site] = $this->company();
        Sanctum::actingAs($this->user(UserRoleEnum::SUPER_ADMIN, $site));

        $this->putJson('/api/v1/companies/'.$company->id, [
            'max_users' => 80,
            'max_sites' => 9,
            'max_assets' => 900,
        ])->assertOk();

        $company->refresh();
        $this->assertSame(80, (int) $company->max_users);
        $this->assertSame(9, (int) $company->max_sites);
        $this->assertSame(900, (int) $company->max_assets);
    }

    /**
     * @return array{0: Company, 1: Site}
     */
    private function company(): array
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create([
            'name' => 'Quota company',
            'type' => CompanyTypeEnum::CORPORATION,
            'max_users' => 5,
            'max_sites' => 2,
            'max_assets' => 50,
        ]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Quota site', 'ar' => 'Quota site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        return [$company, $site];
    }

    private function user(string $role, Site $site, ?Company $company = null): User
    {
        $user = User::factory()->create([
            'current_site_id' => $site->id,
            'company_id' => $company?->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
