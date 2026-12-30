<?php

namespace Tests\Feature\Incidents;

use App\Enums\CompanyTypeEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentTypeEnum;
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

/** IC-21: every role can report an incident, from the app and from the web. */
class EveryRoleReportsIncidentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_reports_an_incident(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $company = Company::query()->create(['name' => 'Sample Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Gardenia', 'ar' => 'Gardenia'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        foreach (UserRoleEnum::all() as $role) {
            $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE, 'current_site_id' => $site->id]);
            $user->assignRole($role);
            $user->assignedSites()->syncWithoutDetaching([$site->id => ['is_primary' => true, 'joined_at' => now()]]);
            Sanctum::actingAs($user, ['*']);

            $app = $this->postJson('/api/v1/mobile/incidents', [
                'incident_type' => IncidentTypeEnum::all()[0],
                'severity' => IncidentSeverityEnum::all()[0],
                'description' => "Reported by {$role}",
            ]);
            $this->assertSame(201, $app->status(), "{$role} in the app: " . $app->getContent());

            $web = $this->postJson('/api/v1/incidents', [
                'site_id' => $site->id,
                'title' => "Reported by {$role}",
                'type' => IncidentTypeEnum::all()[0],
                'severity' => IncidentSeverityEnum::all()[0],
            ]);
            $this->assertSame(201, $web->status(), "{$role} on the web: " . $web->getContent());
        }
    }

    public function test_the_migration_only_adds_to_the_roles_that_miss_it(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $migration = require database_path('migrations/2026_12_27_100000_let_every_role_report_an_incident.php');
        $names = fn (string $role) => Role::findByName($role, 'web')->permissions()->pluck('name')->sort()->values()->all();
        RolePermissions::revoke(UserRoleEnum::TECHNICIAN, [PermissionEnum::INCIDENTS_CREATE]);
        $before = $names(UserRoleEnum::TECHNICIAN);
        $supervisor = $names(UserRoleEnum::SUPERVISOR);

        $migration->up();

        $this->assertSame([PermissionEnum::INCIDENTS_CREATE], array_values(array_diff($names(UserRoleEnum::TECHNICIAN), $before)));
        $this->assertSame([], array_diff($before, $names(UserRoleEnum::TECHNICIAN)));
        $this->assertSame($supervisor, $names(UserRoleEnum::SUPERVISOR));

        $migration->down();

        $this->assertSame($before, $names(UserRoleEnum::TECHNICIAN));
        $this->assertSame($supervisor, $names(UserRoleEnum::SUPERVISOR));
    }
}
