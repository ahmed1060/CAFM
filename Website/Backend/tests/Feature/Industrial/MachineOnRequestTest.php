<?php

namespace Tests\Feature\Industrial;

use App\Enums\IndustrialLevelEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S2 (fix plan 2.C step 2, decision M1): the machine on a request.
 */
class MachineOnRequestTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function request(Site $site, User $by, array $attrs = []): WorkOrder
    {
        return WorkOrder::query()->create(array_merge([
            'site_id' => $site->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Leak',
            'status' => WorkOrderStatusEnum::ASSIGNED,
            'created_by' => $by->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ], $attrs));
    }

    public function test_a_client_user_without_asset_permissions_finds_only_machines_at_its_site(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);
        $this->makeMachine($other);
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER, $site);
        $this->assertFalse($client->can('assets.view_list'));
        Sanctum::actingAs($client);

        $all = $this->getJson('/api/v1/assets/options')->assertOk();
        $this->assertEqualsCanonicalizing([$machine->id, $unit->id], collect($all->json('data'))->pluck('id')->all());

        $unitRow = collect($all->json('data'))->firstWhere('id', $unit->id);
        $this->assertSame($machine->id, $unitRow['machine']['id']);

        $found = $this->getJson('/api/v1/assets/options?search='.urlencode($unit->serial_number))->assertOk();
        $this->assertSame([$unit->id], collect($found->json('data'))->pluck('id')->all());
    }

    public function test_a_scanned_id_from_another_site_says_nothing(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $mine = $this->makeMachine($site);
        $theirs = $this->makeMachine($other);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));

        $ok = $this->getJson('/api/v1/assets/lookup?id='.$mine->id)->assertOk();
        $this->assertSame($mine->id, $ok->json('data.id'));
        $this->assertNotEmpty($ok->json('data.scan_token'));

        $this->getJson('/api/v1/assets/lookup?id='.$theirs->id)->assertNotFound();
        $this->getJson('/api/v1/assets/lookup?id=999999')->assertNotFound();
    }

    public function test_another_sites_machines_cannot_be_listed_by_asking_for_that_site(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $this->makeMachine($other);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));

        $this->getJson('/api/v1/assets/options?site_id='.$other->id)->assertForbidden();
    }

    public function test_the_super_admin_names_the_site(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $admin = $this->makeUser(UserRoleEnum::SUPER_ADMIN, $site);
        $admin->update(['current_site_id' => null]);
        Sanctum::actingAs($admin->fresh());

        $this->getJson('/api/v1/assets/options')->assertStatus(422)->assertJsonValidationErrors('site_id');
        $this->getJson('/api/v1/assets/options?site_id='.$site->id)
            ->assertOk()->assertJsonPath('data.0.id', $machine->id);
    }

    public function test_a_request_cannot_carry_another_sites_machine(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $theirs = $this->makeMachine($other);
        $mine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER, $site));

        $payload = [
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Oil on the floor',
        ];

        $this->postJson('/api/v1/corrective-work-orders', $payload + ['asset_id' => $theirs->id])
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $this->postJson('/api/v1/corrective-work-orders', $payload + ['asset_id' => $mine->id])->assertSuccessful();
        $this->assertSame($mine->id, (int) WorkOrder::query()->latest('id')->value('asset_id'));
    }

    public function test_staff_correct_the_machine_until_the_request_is_closed_and_it_is_logged(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $a = $this->makeMachine($site);
        $b = $this->makeMachine($site);
        $theirs = $this->makeMachine($other);
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, $site);
        Sanctum::actingAs($manager);

        // Assigned already, so the general edit would refuse; the machine can still be corrected.
        $wo = $this->request($site, $manager, ['asset_id' => $a->id, 'assigned_to' => $manager->id]);

        $this->putJson("/api/v1/corrective-work-orders/{$wo->id}/machine", ['asset_id' => $theirs->id])
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $this->putJson("/api/v1/corrective-work-orders/{$wo->id}/machine", ['asset_id' => $b->id])->assertOk();
        $this->assertSame($b->id, (int) $wo->fresh()->asset_id);
        $this->assertDatabaseHas('system_logs', ['subject_id' => $wo->id]);

        $wo->update(['status' => WorkOrderStatusEnum::CLOSED, 'completed_at' => now()]);
        $this->putJson("/api/v1/corrective-work-orders/{$wo->id}/machine", ['asset_id' => $a->id])->assertStatus(422);
    }

    public function test_a_client_cannot_correct_the_machine(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER, $site);
        $wo = $this->request($site, $client);
        Sanctum::actingAs($client);

        $this->putJson("/api/v1/corrective-work-orders/{$wo->id}/machine", ['asset_id' => $machine->id])->assertForbidden();
    }
}
