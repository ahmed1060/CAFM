<?php

namespace Tests\Feature\Security;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * SEC-19: one page can't ask for an unbounded number of rows.
 */
class PageSizeCapTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_size_is_capped_at_one_hundred(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Paging company', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Paging site', 'ar' => 'Paging site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
        $super = User::factory()->create(['current_site_id' => $site->id, 'status' => UserStatusEnum::ACTIVE]);
        $super->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($super);

        $this->getJson('/api/v1/companies?page=1&per_page=1000000')->assertOk()->assertJsonPath('meta.per_page', 100);
        $this->getJson('/api/v1/companies?page=1&per_page=0')->assertOk()->assertJsonPath('meta.per_page', 1);
        $this->getJson('/api/v1/companies?page=1&per_page=25')->assertOk()->assertJsonPath('meta.per_page', 25);
    }
}
