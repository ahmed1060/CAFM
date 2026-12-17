<?php

namespace Tests\Feature\Dashboard;

use App\Enums\AssetStatusEnum;
use App\Enums\CompanyTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Events\NotificationEvent;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Company;
use App\Models\Department;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ActiveReferenceValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_creation_validates_sites_against_the_selected_company(): void
    {
        $this->signInAsSuperAdmin();
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $payload = $this->userPayload($site);
        $payload['company_id'] = $site->company_id;
        $payload['site_ids'] = [$otherSite->id];

        $this->postJson('/api/v1/users', $payload)->assertUnprocessable()->assertJsonValidationErrors('site_ids.0');

        $payload['site_ids'] = [$site->id];
        // P1-29 (INT-08): a technician needs a department.
        $payload['department_ids'] = [Department::query()->create(['company_id' => $site->company_id, 'name' => ['en' => 'Maintenance'], 'active' => true])->id];
        $this->postJson('/api/v1/users', $payload)->assertCreated();
    }

    public function test_user_creation_requires_active_departments_for_both_fields(): void
    {
        $this->signInAsSuperAdmin();
        $site = $this->createSite();
        // P1-30: departments belong to the user's company.
        $department = Department::query()->create([
            'company_id' => $site->company_id,
            'name' => ['en' => 'Test department', 'ar' => 'Test department'],
            'active' => false,
        ]);
        $payload = $this->userPayload($site) + [
            'department_id' => $department->id,
            'department_ids' => [$department->id],
        ];

        $this->postJson('/api/v1/users', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['department_id', 'department_ids.0']);

        $department->update(['active' => true]);
        $department->delete();
        $this->postJson('/api/v1/users', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['department_id', 'department_ids.0']);

        $department->restore();
        $this->postJson('/api/v1/users', $payload)->assertCreated();
    }

    #[DataProvider('invalidAssetStates')]
    public function test_corrective_creation_requires_an_active_asset_at_its_site(string $state): void
    {
        $this->signInAsSuperAdmin();
        $site = $this->createSite();
        $asset = Asset::query()->create([
            'serial_number' => 'TEST-ASSET',
            'name' => ['en' => 'Test asset', 'ar' => 'Test asset'],
            'site_id' => $state === 'other company' ? $this->createSite()->id : $site->id,
            'status' => $state === 'offline' ? AssetStatusEnum::OFFLINE : AssetStatusEnum::OPERATIONAL,
        ]);
        if ($state === 'deleted') {
            $asset->delete();
        }

        $payload = [
            'site_id' => $site->id,
            'asset_id' => $asset->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Test corrective',
        ];

        $this->postJson('/api/v1/corrective-work-orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('asset_id');

        if ($state === 'other company') {
            unset($payload['asset_id']);
            $this->postJson('/api/v1/corrective-work-orders', $payload)->assertCreated();
            $order = WorkOrder::query()->sole();
            $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['asset_id' => $asset->id])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('asset_id');

            // P1-34: an asset never moves to another site, so the order takes an asset at its site.
            $localAsset = Asset::query()->create([
                'serial_number' => 'TEST-ASSET-LOCAL',
                'name' => ['en' => 'Local asset', 'ar' => 'Local asset'],
                'site_id' => $site->id,
                'status' => AssetStatusEnum::OPERATIONAL,
            ]);
            $this->putJson("/api/v1/corrective-work-orders/{$order->id}", ['asset_id' => $localAsset->id])->assertOk();
            $this->assertEquals($localAsset->id, $order->refresh()->asset_id);
        }
    }

    public static function invalidAssetStates(): array
    {
        return [
            'offline asset' => ['offline'],
            'archived asset' => ['deleted'],
            'asset from another company' => ['other company'],
        ];
    }

    public function test_corrective_location_uses_the_clients_current_site(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $client = User::factory()->create(['current_site_id' => $site->id]);
        $client->assignRole(UserRoleEnum::CLIENT_USER);
        Sanctum::actingAs($client);

        $building = Building::query()->create([
            'site_id' => $otherSite->id,
            'name' => ['en' => 'Test building', 'ar' => 'Test building'],
        ]);
        // P1-19: a client user must choose a department.
        $department = Department::query()->create(['company_id' => $site->company_id, 'name' => ['en' => 'Cleaning', 'ar' => 'Cleaning'], 'active' => true]);
        $payload = [
            'building_id' => $building->id,
            'department_id' => $department->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Test corrective',
        ];

        $this->postJson('/api/v1/corrective-work-orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('building_id');

        $building->update(['site_id' => $site->id]);
        $this->postJson('/api/v1/corrective-work-orders', $payload)->assertCreated();
        $this->assertEquals($site->id, WorkOrder::query()->sole()->site_id);
    }

    public function test_corrective_assignment_requires_an_active_technician_at_its_site(): void
    {
        $actor = $this->signInAsSuperAdmin();
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $order = WorkOrder::query()->create([
            'site_id' => $site->id,
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'description' => 'Test corrective',
            'created_by' => $actor->id,
            'wo_number' => 'TEST-CORRECTIVE',
        ]);
        $technician = User::factory()->create([
            'current_site_id' => $otherSite->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $technician->assignRole(UserRoleEnum::TECHNICIAN);
        $url = "/api/v1/corrective-work-orders/{$order->id}/assign";
        $payload = ['assigned_to' => $technician->id];

        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('assigned_to');

        $technician->assignedSites()->attach($site->id);
        $technician->update(['status' => UserStatusEnum::SUSPENDED]);
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('assigned_to');

        $technician->update(['status' => UserStatusEnum::ACTIVE]);
        $technician->delete();
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('assigned_to');

        $technician->restore();
        $this->postJson($url, $payload)->assertOk();
        $this->assertEquals($technician->id, $order->refresh()->assigned_to);
    }

    public function test_site_manager_assignment_requires_an_active_manager_in_the_company(): void
    {
        $this->signInAsSuperAdmin();
        $site = $this->createSite();
        $otherSite = $this->createSite();
        $manager = User::factory()->create([
            'current_site_id' => $otherSite->id,
            'status' => UserStatusEnum::ACTIVE,
        ]);
        $manager->assignRole(UserRoleEnum::SITE_MANAGER);
        $url = "/api/v1/sites/{$site->id}/assign-manager";
        $payload = ['site_manager_id' => $manager->id];

        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('site_manager_id');

        $manager->assignedSites()->attach($site->id);
        $manager->update(['status' => UserStatusEnum::SUSPENDED]);
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('site_manager_id');

        $manager->update(['status' => UserStatusEnum::ACTIVE]);
        $this->postJson($url, $payload)->assertOk();
        $this->assertEquals($manager->id, $site->refresh()->site_manager_id);
    }

    private function signInAsSuperAdmin(): User
    {
        $this->seed(RolePermissionSeeder::class);
        Event::fake([NotificationEvent::class]);
        $user = User::factory()->create(['status' => UserStatusEnum::ACTIVE]);
        $user->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($user);

        return $user;
    }

    private function createSite(int $status = SiteStatusEnum::ACTIVE): Site
    {
        $company = Company::query()->create([
            'name' => fake()->unique()->company(),
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        return Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Test site', 'ar' => 'Test site'],
            'status' => $status,
        ]);
    }

    private function userPayload(Site $site): array
    {
        return [
            'site_ids' => [$site->id],
            'first_name' => 'Test',
            'last_name' => 'Technician',
            'email' => 'reference-user@example.test',
            'password' => 'test-password',
            'role' => UserRoleEnum::TECHNICIAN,
        ];
    }
}
