<?php

namespace Tests\Feature\Sites;

use App\Enums\CompanyTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Support\RolePermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Owner, 7 Dec 2026: site managers and clients pick their site when they send a request.
 */
class SiteListForRequestersTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_site_manager_and_a_client_list_only_their_own_site_and_cannot_open_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        [$own] = [$this->makeSite('Own'), $this->makeSite('Other')];

        foreach ([UserRoleEnum::SITE_MANAGER, UserRoleEnum::CLIENT_USER] as $role) {
            $user = User::factory()->create(['current_site_id' => $own->id, 'status' => UserStatusEnum::ACTIVE]);
            $user->assignRole($role);
            Sanctum::actingAs($user);

            $ids = collect($this->getJson('/api/v1/sites')->assertOk()->json('data'))->pluck('id')->all();
            $this->assertSame([$own->id], $ids, $role);
            $this->getJson('/api/v1/sites/'.$own->id)->assertForbidden();
        }
    }

    public function test_the_migration_adds_the_permission_to_roles_that_already_exist(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $roles = [UserRoleEnum::SITE_MANAGER, UserRoleEnum::CLIENT_USER];
        $has = fn (string $role) => Role::findByName($role, 'web')->permissions()->where('name', PermissionEnum::SITES_VIEW_LIST)->exists();
        foreach ($roles as $role) {
            RolePermissions::revoke($role, [PermissionEnum::SITES_VIEW_LIST]);
        }

        $migration = require database_path('migrations/2026_12_23_100000_grant_site_list_to_site_managers_and_clients.php');
        $migration->up();
        foreach ($roles as $role) {
            $this->assertTrue($has($role), $role);
        }

        $migration->down();
        foreach ($roles as $role) {
            $this->assertFalse($has($role), $role);
        }
    }

    private function makeSite(string $name): Site
    {
        $company = Company::query()->create(['name' => $name.' Co', 'type' => CompanyTypeEnum::CORPORATION]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => $name, 'ar' => $name],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }
}
