<?php

namespace Tests\Feature\Users;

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
 * P1-35 follow-up: the site forms list only the site managers of the site's company,
 * found the same way the site manager rule finds them (by company or by a site of it).
 */
class UserCompanyFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_user_list_can_be_limited_to_one_company(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $ours = Company::query()->create(['name' => 'Ours', 'type' => CompanyTypeEnum::CORPORATION]);
        $theirs = Company::query()->create(['name' => 'Theirs', 'type' => CompanyTypeEnum::CORPORATION]);
        $ourSite = $this->makeSite($ours, 'Gardenia');
        $theirSite = $this->makeSite($theirs, 'Lotus');

        $admin = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $ourSite->id]);
        $admin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($admin);

        $byCompany = $this->manager(['company_id' => $ours->id, 'current_site_id' => null]);
        $bySite = $this->manager(['current_site_id' => $ourSite->id], $ourSite);
        $other = $this->manager(['current_site_id' => $theirSite->id], $theirSite);

        $ids = collect($this->getJson("/api/v1/users?role=site_manager&company_id={$ours->id}")
            ->assertOk()->json('data'))->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();

        $this->assertSame(collect([$byCompany->id, $bySite->id])->sort()->values()->all(), $ids);
        $this->assertNotContains($other->id, $ids);

        $all = collect($this->getJson('/api/v1/users?role=site_manager')->assertOk()->json('data'))->pluck('id');
        $this->assertContains($other->id, $all->map(fn ($id) => (int) $id)->all());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function manager(array $attributes, ?Site $site = null): User
    {
        $user = User::factory()->create(array_merge(['status' => UserStatusEnum::ACTIVE], $attributes));
        $user->assignRole(UserRoleEnum::SITE_MANAGER);
        if ($site !== null) {
            $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
        }

        return $user;
    }

    private function makeSite(Company $company, string $name): Site
    {
        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }
}
