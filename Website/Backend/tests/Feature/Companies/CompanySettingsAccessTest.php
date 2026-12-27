<?php

namespace Tests\Feature\Companies;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** The company settings follow the company form's permissions. */
class CompanySettingsAccessTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->company = Company::query()->create(['name' => 'Company A', 'type' => 1]);
        $this->company->forceFill(['two_factor_required' => true])->save();
        $this->site = Site::query()->create([
            'company_id' => $this->company->id,
            'name' => ['en' => 'Site A', 'ar' => 'Site A'],
            'status' => 1,
        ]);
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create(['current_site_id' => $this->site->id, 'company_id' => $this->company->id]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([$this->site->id]);
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    /** @return list<int> */
    private function tryAll(): array
    {
        return [
            $this->putJson('/api/v1/settings/security', ['two_factor_required' => false])->status(),
            $this->putJson('/api/v1/settings/client-info', ['name' => 'Changed'])->status(),
            $this->putJson('/api/v1/settings/notification-settings', ['notification_settings' => ['email' => false]])->status(),
        ];
    }

    public function test_the_default_roles(): void
    {
        foreach (array_diff(UserRoleEnum::all(), [UserRoleEnum::SUPER_ADMIN]) as $role) {
            $this->signIn($role);
            $this->assertSame([403, 403, 403], $this->tryAll(), $role);
        }
        $company = $this->company->fresh();
        $this->assertTrue((bool) $company->two_factor_required);
        $this->assertSame('Company A', $company->name);
    }

    public function test_the_company_permissions_open_them(): void
    {
        $admin = $this->signIn(UserRoleEnum::ADMIN);
        $admin->givePermissionTo(PermissionEnum::COMPANIES_CONFIGURE_SETTINGS);
        $this->assertSame([403, 200, 200], $this->tryAll());

        $admin->givePermissionTo(PermissionEnum::COMPANIES_TOGGLE_2FA);
        $this->putJson('/api/v1/settings/security', ['two_factor_required' => false])->assertOk();
        $this->assertFalse((bool) $this->company->fresh()->two_factor_required);
    }
}
