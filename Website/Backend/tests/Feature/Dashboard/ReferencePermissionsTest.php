<?php

namespace Tests\Feature\Dashboard;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Building;
use App\Models\Company;
use App\Models\Floor;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReferencePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviewed_routes_require_an_explicit_permission_or_role(): void
    {
        $controllers = [
            'AssetCategoryController', 'AssetMediaController', 'BuildingController',
            'ChecklistController', 'ChecklistTaskGroupController', 'FloorController',
            'MaintenanceTaskController', 'SiteServiceSlaController', 'UnitController', 'ZoneController',
        ];
        $reviewedActions = ['CompanyController@export', 'UserController@assignDepartments'];
        $missing = [];

        foreach (Route::getRoutes() as $route) {
            $action = class_basename($route->getActionName());
            $controller = str($action)->before('@')->toString();
            if (! in_array($controller, $controllers, true) && ! in_array($action, $reviewedActions, true)) {
                continue;
            }

            if (! collect($route->gatherMiddleware())->contains(fn (string $middleware) => str_starts_with($middleware, 'permission:') || str_starts_with($middleware, 'role:'))) {
                $missing[] = $action;
            }
        }

        $this->assertSame([], array_values(array_unique($missing)));
    }

    #[DataProvider('referenceLists')]
    public function test_reference_routes_require_read_and_write_permissions(string $endpoint, string $reader, string $writer): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->site();
        $this->signIn($site);
        $this->getJson("/api/v1/{$endpoint}")->assertForbidden();

        $this->signIn($site, $reader);
        $this->getJson("/api/v1/{$endpoint}")->assertOk();
        $this->postJson("/api/v1/{$endpoint}")->assertForbidden();

        $this->signIn($site, $writer);
        $this->postJson("/api/v1/{$endpoint}")->assertUnprocessable();
    }

    public static function referenceLists(): array
    {
        return [
            ['asset-categories', UserRoleEnum::SITE_MANAGER, UserRoleEnum::SUPER_ADMIN],
            ['asset-media', UserRoleEnum::TECHNICIAN, UserRoleEnum::SITE_MANAGER],
            ['checklists', UserRoleEnum::TECHNICIAN, UserRoleEnum::SUPERVISOR],
            ['checklist-task-groups', UserRoleEnum::SUPERVISOR, UserRoleEnum::SUPER_ADMIN],
            ['maintenance-tasks', UserRoleEnum::TECHNICIAN, UserRoleEnum::SUPERVISOR],
            ['buildings', UserRoleEnum::CLIENT_USER, UserRoleEnum::SUPER_ADMIN],
            ['floors', UserRoleEnum::SUPERVISOR, UserRoleEnum::SUPER_ADMIN],
            ['units', UserRoleEnum::SUPERVISOR, UserRoleEnum::SUPER_ADMIN],
            ['zones', UserRoleEnum::SUPERVISOR, UserRoleEnum::SUPER_ADMIN],
            ['site-service-slas', UserRoleEnum::ADMIN, UserRoleEnum::SUPER_ADMIN],
        ];
    }

    #[DataProvider('requestRoles')]
    public function test_request_location_pickers_remain_available(string $role): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->site();
        $name = ['en' => 'Test location', 'ar' => 'Test location'];
        $building = Building::query()->create(['site_id' => $site->id, 'name' => $name]);
        $floor = Floor::query()->create(['building_id' => $building->id, 'name' => $name]);
        $this->signIn($site, $role);

        $this->getJson('/api/v1/buildings')->assertOk()->assertJsonPath('data.0.id', $building->id);
        $this->getJson("/api/v1/buildings/{$building->id}/floors")->assertOk()->assertJsonPath('data.0.id', $floor->id);
        $this->getJson("/api/v1/buildings/{$building->id}/units")->assertOk();
        $this->getJson("/api/v1/floors/{$floor->id}/units")->assertOk();
    }

    public static function requestRoles(): array
    {
        return [[UserRoleEnum::CLIENT_USER], [UserRoleEnum::TECHNICIAN]];
    }

    public function test_site_structure_write_requires_site_edit_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->site();
        $payload = ['site_id' => $site->id, 'name' => ['en' => 'Test building', 'ar' => 'Test building']];
        $this->signIn($site, UserRoleEnum::CLIENT_USER);
        $this->postJson('/api/v1/buildings', $payload)->assertForbidden();
        $this->assertDatabaseCount('buildings', 0);

        $this->signIn($site, UserRoleEnum::SUPER_ADMIN);
        $this->postJson('/api/v1/buildings', $payload)->assertSuccessful();
        $this->assertDatabaseCount('buildings', 1);
    }

    private function site(): Site
    {
        $company = Company::query()->create(['name' => 'Test Company', 'type' => CompanyTypeEnum::CORPORATION]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Test site', 'ar' => 'Test site'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    private function signIn(Site $site, ?string $role = null): void
    {
        $user = User::factory()->create([
            'company_id' => $site->company_id,
            'current_site_id' => $site->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        if ($role !== null) {
            $user->assignRole($role);
        }
        Sanctum::actingAs($user);
    }
}
