<?php

namespace Tests\Feature\Roles;

use App\Enums\PermissionEnum as P;
use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** IC-20: what came out of a wide permission is its own, and no role lost or gained anything by it. */
class SplitPermissionsTest extends TestCase
{
    use RefreshDatabase;

    /** new permission => [the one it came out of, whether that one is still needed with it] */
    private const SPLIT = [
        P::PPM_EXPORT => [P::PPM_VIEW_LIST, true],
        P::COMPANIES_EXPORT => [P::COMPANIES_VIEW_LIST, true],
        P::INCIDENTS_EXPORT => [P::INCIDENTS_VIEW_LIST, true],
        P::WORK_PERMITS_EXPORT => [P::WORK_PERMITS_VIEW_LIST, true],
        P::SITES_DELETE_LOCATIONS => [P::SITES_EDIT, true],
        P::SITES_EDIT_SLA => [P::SITES_EDIT, false],
        P::ASSETS_MANAGE_LINES => [P::ASSETS_EDIT, false],
        P::SPARE_PARTS_DELETE => [P::SPARE_PARTS_MANAGE, true],
    ];

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Company A', 'type' => 1]);
        $this->site = Site::query()->create(['company_id' => $company->id, 'name' => ['en' => 'Site A', 'ar' => 'Site A'], 'status' => 1]);
    }

    /** @param  list<string>  $permissions */
    private function signInWith(array $permissions): void
    {
        $user = User::factory()->create(['current_site_id' => $this->site->id, 'company_id' => $this->site->company_id]);
        $user->assignRole(Role::findOrCreate('split_test', 'web'));
        $user->assignedSites()->syncWithoutDetaching([$this->site->id]);
        $user->givePermissionTo($permissions);
        Sanctum::actingAs($user, ['*']);
    }

    /** @return array<string, list<array{string, string}>> */
    private function routes(): array
    {
        return [
            P::PPM_EXPORT => [['GET', 'ppm-plans/export'], ['GET', 'open-ppms/export']],
            P::COMPANIES_EXPORT => [['GET', 'companies/export']],
            P::INCIDENTS_EXPORT => [['GET', 'incidents/export']],
            P::WORK_PERMITS_EXPORT => [['GET', 'work-permits/export']],
            P::SITES_DELETE_LOCATIONS => [['DELETE', 'buildings/999999'], ['DELETE', 'floors/999999'], ['DELETE', 'units/999999'], ['DELETE', 'zones/999999']],
            P::SITES_EDIT_SLA => [['POST', 'site-service-slas'], ['PUT', 'site-service-slas/999999'], ['DELETE', 'site-service-slas/999999']],
            P::ASSETS_MANAGE_LINES => [['POST', 'production-lines'], ['PUT', 'production-lines/999999'], ['DELETE', 'production-lines/999999']],
            P::SPARE_PARTS_DELETE => [['DELETE', 'asset-spare-parts/999999'], ['DELETE', 'parts-catalog/999999/suppliers/999999']],
        ];
    }

    private function answerTo(string $method, string $path): int
    {
        return $this->json($method, '/api/v1/'.$path)->baseResponse->getStatusCode();
    }

    public function test_the_wide_permission_alone_no_longer_opens_it(): void
    {
        foreach (self::SPLIT as $new => [$old]) {
            $this->signInWith([$old]);
            foreach ($this->routes()[$new] as [$method, $path]) {
                $this->assertSame(403, $this->answerTo($method, $path), "$old on $method $path");
            }
        }
    }

    public function test_the_new_permission_opens_it(): void
    {
        foreach (self::SPLIT as $new => [$old, $together]) {
            $this->signInWith($together ? [$old, $new] : [$new]);
            foreach ($this->routes()[$new] as [$method, $path]) {
                $this->assertContains($this->answerTo($method, $path), [200, 202, 404, 422], "$new on $method $path");
            }
            if ($together) {
                $this->signInWith([$new]);
                foreach ($this->routes()[$new] as [$method, $path]) {
                    $this->assertSame(403, $this->answerTo($method, $path), "$new alone on $method $path");
                }
            }
        }
    }

    public function test_the_checklists_export_needs_both(): void
    {
        foreach ([[[P::PPM_CREATE_PLAN], false], [[P::PPM_VIEW_LIST, P::PPM_EXPORT], false], [[P::PPM_CREATE_PLAN, P::PPM_EXPORT], true]] as [$permissions, $opens]) {
            $this->signInWith($permissions);
            $this->assertSame($opens, $this->answerTo('GET', 'checklists/export') !== 403, implode(' + ', $permissions));
        }
    }

    public function test_the_upgrade_gives_each_role_what_it_already_could_do_and_nothing_else(): void
    {
        // A database from before the split, with a role someone made on the Roles screen.
        Permission::query()->whereIn('name', array_keys(self::SPLIT))->get()->each(fn ($permission) => $permission->delete());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $custom = Role::findOrCreate('custom_role', 'web');
        $custom->givePermissionTo([P::SITES_EDIT, P::PPM_CREATE_PLAN]);
        $before = Role::with('permissions')->get()->mapWithKeys(fn ($r) => [$r->name => $r->permissions->pluck('name')->all()])->all();

        $migration = require database_path('migrations/2026_12_26_130000_split_wide_permissions.php');
        $migration->up();
        $migration->up();

        foreach ($before as $name => $had) {
            $expected = $had;
            foreach (self::SPLIT as $new => [$old]) {
                if ($name === UserRoleEnum::SUPER_ADMIN || in_array($old, $had, true) || ($new === P::PPM_EXPORT && in_array(P::PPM_CREATE_PLAN, $had, true))) {
                    $expected[] = $new;
                }
            }
            $this->assertEqualsCanonicalizing($expected, Role::findByName($name, 'web')->permissions()->pluck('name')->all(), $name);
        }
        // The same as a new installation gets from the seeder.
        $this->assertEqualsCanonicalizing(P::forAdminRole(), Role::findByName(UserRoleEnum::ADMIN, 'web')->permissions()->pluck('name')->all());
        $this->assertEqualsCanonicalizing(P::forSiteManagerRole(), Role::findByName(UserRoleEnum::SITE_MANAGER, 'web')->permissions()->pluck('name')->all());

        $migration->down();
        foreach ($before as $name => $had) {
            $this->assertEqualsCanonicalizing($had, Role::findByName($name, 'web')->permissions()->pluck('name')->all(), $name);
        }
    }
}
