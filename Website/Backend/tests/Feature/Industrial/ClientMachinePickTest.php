<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\Site;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * IC-11 (owner, 24 Dec 2026): a client user may put only an Industrial machine on a request.
 * Facility requests stay as in V2 (PR 101: the client picks no asset); staff are unchanged.
 */
class ClientMachinePickTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function facilityAsset(Site $site)
    {
        return $this->makeAsset($site, ['asset_domain' => AssetDomainEnum::FACILITY, 'status' => \App\Enums\AssetStatusEnum::OPERATIONAL]);
    }

    /** @return array<string, mixed> */
    private function newRequest(array $extra = []): array
    {
        return array_merge([
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Oil on the floor',
        ], $extra);
    }

    public function test_on_a_mixed_site_a_client_lists_only_industrial_machines_and_staff_list_both(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $machine = $this->makeMachine($site);
        $chiller = $this->facilityAsset($site);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));
        $client = $this->getJson('/api/v1/assets/options')->assertOk();
        $this->assertSame([$machine->id], collect($client->json('data'))->pluck('id')->all());
        $client->assertJsonPath('meta.industrial_only', true);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $staff = $this->getJson('/api/v1/assets/options')->assertOk();
        $this->assertEqualsCanonicalizing([$machine->id, $chiller->id], collect($staff->json('data'))->pluck('id')->all());
        $staff->assertJsonPath('meta.industrial_only', false);
    }

    public function test_on_a_facility_site_a_client_gets_no_assets(): void
    {
        $mall = $this->makeSite('Mall', SiteDomainEnum::FACILITY);
        $this->facilityAsset($mall);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $mall));

        $this->getJson('/api/v1/assets/options')->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.site_domain', SiteDomainEnum::FACILITY)
            ->assertJsonPath('meta.industrial_only', true);
    }

    public function test_a_client_scanning_a_facility_sticker_finds_nothing(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $machine = $this->makeMachine($site);
        $chiller = $this->facilityAsset($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));

        $this->getJson('/api/v1/assets/lookup?id='.$machine->id)->assertOk()->assertJsonPath('data.id', $machine->id);
        $this->getJson('/api/v1/assets/lookup?id='.$chiller->id)->assertNotFound();
    }

    public function test_the_server_refuses_a_facility_asset_from_a_client_and_takes_an_industrial_one(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $machine = $this->makeMachine($site);
        $chiller = $this->facilityAsset($site);
        $hard = $this->makeDepartment($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));

        $this->postJson('/api/v1/corrective-work-orders', $this->newRequest(['department_id' => $hard->id, 'asset_id' => $chiller->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['asset_id' => 'A client can put only an Industrial machine on a request.']);

        $this->postJson('/api/v1/corrective-work-orders', $this->newRequest(['department_id' => $hard->id, 'asset_id' => $machine->id]))
            ->assertSuccessful();
        $this->assertSame($machine->id, (int) WorkOrder::query()->latest('id')->value('asset_id'));
    }

    public function test_a_client_on_a_facility_site_still_sends_a_request_with_no_asset(): void
    {
        $mall = $this->makeSite('Mall', SiteDomainEnum::FACILITY);
        $hard = $this->makeDepartment($mall);
        $chiller = $this->facilityAsset($mall);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $mall));

        $this->postJson('/api/v1/corrective-work-orders', $this->newRequest(['department_id' => $hard->id]))->assertSuccessful();
        $this->postJson('/api/v1/corrective-work-orders', $this->newRequest(['department_id' => $hard->id, 'asset_id' => $chiller->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['asset_id' => 'A client can put only an Industrial machine on a request.']);
    }

    public function test_staff_still_put_a_facility_asset_on_a_request(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $chiller = $this->facilityAsset($site);
        $hard = $this->makeDepartment($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER, $site));

        $this->postJson('/api/v1/corrective-work-orders', $this->newRequest(['department_id' => $hard->id, 'asset_id' => $chiller->id]))
            ->assertSuccessful();
        $this->assertSame($chiller->id, (int) WorkOrder::query()->latest('id')->value('asset_id'));
    }

    public function test_a_client_given_the_edit_permission_still_cannot_set_a_facility_asset(): void
    {
        $site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        $machine = $this->makeMachine($site);
        $chiller = $this->facilityAsset($site);
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER, $site);
        $client->givePermissionTo(PermissionEnum::CORRECTIVE_EDIT);
        Sanctum::actingAs($client->fresh());
        $wo = WorkOrder::query()->create([
            'site_id' => $site->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak',
            'status' => \App\Enums\WorkOrderStatusEnum::ASSIGNED,
            'created_by' => $client->id,
            'wo_number' => 'WO-IC11',
            'work_order_type' => \App\Enums\WorkOrderTypeEnum::CORRECTIVE,
            'asset_id' => $machine->id,
        ]);

        $this->putJson("/api/v1/corrective-work-orders/{$wo->id}/machine", ['asset_id' => $chiller->id])
            ->assertStatus(422)->assertJsonValidationErrors(['asset_id' => 'A client can put only an Industrial machine on a request.']);
    }
}
