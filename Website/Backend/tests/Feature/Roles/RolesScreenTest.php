<?php

namespace Tests\Feature\Roles;

use App\Enums\PermissionEnum as P;
use App\Enums\UserRoleEnum;
use App\Models\ChecklistTaskGroup;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** What the Roles screen offers, and the two permissions that were the super admin's by role (IC-20). */
class RolesScreenTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_26_140000_open_categories_and_task_groups_and_take_exports_from_technicians.php';

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Company A', 'type' => 1]);
        $this->site = Site::query()->create(['company_id' => $company->id, 'name' => ['en' => 'Site A', 'ar' => 'Site A'], 'status' => 1]);
    }

    private function signIn(string $role): User
    {
        $user = User::factory()->create(['current_site_id' => $this->site->id, 'company_id' => $this->site->company_id]);
        $user->assignRole($role);
        $user->assignedSites()->syncWithoutDetaching([$this->site->id]);
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    public function test_a_permission_that_changes_nothing_is_not_offered_and_saving_keeps_it(): void
    {
        $this->signIn(UserRoleEnum::SUPER_ADMIN);
        $role = Role::findByName(UserRoleEnum::ADMIN, 'web');
        $url = "/api/v1/roles/{$role->id}/permissions";

        $offered = collect($this->getJson('/api/v1/permissions')->assertOk()->json('data'))->pluck('name');
        $this->assertSame([], $offered->intersect(P::withoutEffect())->all());
        // Nor the audit log: it is the super admin's (decision A1).
        $this->assertNotContains('view system logs', $offered);
        $this->assertCount(Permission::query()->count() - count(P::notOnRolesScreen()), $offered);

        $shown = collect($this->getJson($url)->assertOk()->json('data'))->pluck('name');
        $this->assertSame([], $shown->intersect(P::withoutEffect())->all());

        // The screen sends back what it showed, less one.
        $before = $role->permissions()->pluck('name')->all();
        $this->assertNotSame([], array_intersect($before, P::withoutEffect()));
        $this->putJson($url, ['permission_names' => $shown->reject(fn ($name) => $name === P::INCIDENTS_EXPORT)->values()->all()])->assertOk();
        $this->assertEqualsCanonicalizing(array_values(array_diff($before, [P::INCIDENTS_EXPORT])), $role->permissions()->pluck('name')->all());
    }

    /** The two dashboard answers that carry the filter flags are the only places left; no screen reads them. */
    public function test_no_route_asks_for_a_permission_that_is_not_offered(): void
    {
        foreach (File::allFiles(app_path('Http/Controllers')) as $file) {
            preg_match_all('/middleware\([^;]*;/s', $file->getContents(), $middleware);
            foreach (P::withoutEffect() as $name) {
                $constant = array_search($name, (new \ReflectionClass(P::class))->getConstants(), true);
                $this->assertDoesNotMatchRegularExpression("/PermissionEnum::{$constant}\\b/", implode("\n", $middleware[0]), $file->getFilename());
            }
        }
    }

    public function test_categories_and_task_groups_open_with_their_permission(): void
    {
        $group = ChecklistTaskGroup::query()->create(['name' => ['en' => 'Group', 'ar' => 'مجموعة'], 'order' => 1]);
        $admin = $this->signIn(UserRoleEnum::ADMIN);
        $this->postJson('/api/v1/asset-categories')->assertForbidden();
        $this->postJson('/api/v1/checklist-task-groups')->assertForbidden();
        $this->deleteJson("/api/v1/checklist-task-groups/{$group->id}")->assertForbidden();
        $this->getJson("/api/v1/checklist-task-groups/{$group->id}")->assertOk();

        $admin->givePermissionTo(P::SETTINGS_MANAGE_CATEGORIES);
        $this->postJson('/api/v1/asset-categories')->assertUnprocessable();
        $this->postJson('/api/v1/checklist-task-groups')->assertForbidden();

        $admin->givePermissionTo(P::SETTINGS_MANAGE_TASK_GROUPS);
        $this->postJson('/api/v1/checklist-task-groups')->assertUnprocessable();
        $this->deleteJson("/api/v1/checklist-task-groups/{$group->id}")->assertOk();
    }

    public function test_only_the_super_admin_starts_with_them_and_only_the_technician_loses_the_exports(): void
    {
        $new = [P::SETTINGS_MANAGE_CATEGORIES, P::SETTINGS_MANAGE_TASK_GROUPS];
        $exports = [P::COMPANIES_EXPORT, P::PPM_EXPORT, P::WORK_PERMITS_EXPORT];
        $held = fn () => Role::with('permissions')->get()->mapWithKeys(fn ($r) => [$r->name => $r->permissions->pluck('name')->sort()->values()->all()])->all();
        $seeded = $held();
        foreach ($seeded as $role => $names) {
            $this->assertSame($role === UserRoleEnum::SUPER_ADMIN ? 2 : 0, count(array_intersect($new, $names)), $role);
        }
        $this->assertSame([], array_intersect($exports, $seeded[UserRoleEnum::TECHNICIAN]));
        $this->assertContains(P::INCIDENTS_EXPORT, $seeded[UserRoleEnum::CLIENT_USER]);
        $this->assertContains(P::WORK_PERMITS_EXPORT, $seeded[UserRoleEnum::CLIENT_USER]);

        $migration = require database_path(self::MIGRATION);
        $migration->down();
        $this->assertSame(0, Permission::query()->whereIn('name', $new)->count());
        $this->assertCount(3, array_intersect($exports, $held()[UserRoleEnum::TECHNICIAN]));

        $migration->up();
        $migration->up();
        $this->assertSame($seeded, $held());
    }
}
