<?php

namespace Tests\Feature\Industrial;

use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\Site;
use App\Models\WorkOrder;
use App\Services\Industrial\MachineOnRequestGuard;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S2 part 3 (decision M2): per-site "Require machine scan".
 * Merge decision #14 (owner, Dec 22): it applies to a Hard department and an Industrial asset only;
 * Phase 1's department replaces the old request type (P1-31). With no asset chosen, the site
 * domain (owner, Dec 22) makes an Industrial request on a Hard department ask for its machine.
 */
class MachineScanRuleTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function scanOnlySite(): Site
    {
        $site = $this->makeSite();
        $site->forceFill(['require_machine_scan' => true])->save();

        return $site;
    }

    /** @return array<string, mixed> */
    private function maintenance(Site $site, array $extra = []): array
    {
        return array_merge([
            'department_id' => $this->hardDepartment($site)->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Seamer leaking',
        ], $extra);
    }

    /** @var array<int, \App\Models\Department> */
    private array $hard = [];

    private function hardDepartment(Site $site): \App\Models\Department
    {
        return $this->hard[$site->id] ??= $this->makeDepartment($site, 'Maintenance');
    }

    public function test_a_client_must_scan_the_machine_on_a_scan_only_site(): void
    {
        $site = $this->scanOnlySite();
        $machine = $this->makeMachine($site);
        $other = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $site));

        // No machine chosen on an Industrial site: the machine is needed (see the class note).
        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($site))
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');

        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($site, ['asset_id' => $machine->id]))
            ->assertStatus(422)->assertJsonValidationErrors('scan_token');

        // A token for another machine doesn't count.
        $otherToken = $this->getJson('/api/v1/assets/lookup?id='.$other->id)->json('data.scan_token');
        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($site, ['asset_id' => $machine->id, 'scan_token' => $otherToken]))
            ->assertStatus(422)->assertJsonValidationErrors('scan_token');

        $token = $this->getJson('/api/v1/assets/lookup?id='.$machine->id)->json('data.scan_token');
        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($site, ['asset_id' => $machine->id, 'scan_token' => $token]))
            ->assertSuccessful();

        $wo = WorkOrder::query()->latest('id')->first();
        $this->assertSame($machine->id, (int) $wo->asset_id);
        $this->assertSame(MachineOnRequestGuard::SOURCE_SCANNED, (int) $wo->machine_source);
    }

    public function test_staff_may_pick_the_machine_with_a_note_when_the_sticker_is_damaged(): void
    {
        $site = $this->scanOnlySite();
        $machine = $this->makeMachine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SITE_MANAGER, $site));

        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($site, ['asset_id' => $machine->id]))
            ->assertStatus(422)->assertJsonValidationErrors('machine_note');

        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($site, [
            'asset_id' => $machine->id,
            'machine_note' => 'Sticker torn',
        ]))->assertSuccessful();

        $wo = WorkOrder::query()->latest('id')->first();
        $this->assertSame(MachineOnRequestGuard::SOURCE_PICKED, (int) $wo->machine_source);
        $this->assertSame('Sticker torn', $wo->machine_note);
    }

    public function test_soft_service_requests_and_sites_without_the_setting_need_no_scan(): void
    {
        $scanOnly = $this->scanOnlySite();
        $client = $this->makeUser(UserRoleEnum::CLIENT_USER, $scanOnly);
        Sanctum::actingAs($client);

        // A Soft department needs no scan, even with a machine picked.
        $soft = $this->makeDepartment($scanOnly, 'Cleaning', \App\Enums\ServiceClassEnum::SOFT);
        $softMachine = $this->makeMachine($scanOnly);
        $this->postJson('/api/v1/corrective-work-orders', [
            'department_id' => $soft->id,
            'asset_id' => $softMachine->id,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Spill',
        ])->assertSuccessful();

        // A Facility asset needs no scan, even in a Hard department. Staff send it: since IC-11
        // (owner, 24 Dec) a client puts only an Industrial machine on a request.
        $facility = $this->makeAsset($scanOnly, ['asset_domain' => \App\Enums\AssetDomainEnum::FACILITY, 'status' => \App\Enums\AssetStatusEnum::OPERATIONAL]);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $scanOnly));
        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($scanOnly, ['asset_id' => $facility->id]))
            ->assertSuccessful();

        // A site without the setting: picking from the list is fine and recorded as picked.
        $plain = $this->makeSite('Plain');
        $machine = $this->makeMachine($plain);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::CLIENT_USER, $plain));
        $this->postJson('/api/v1/corrective-work-orders', $this->maintenance($plain, ['asset_id' => $machine->id]))
            ->assertSuccessful();
        $this->assertSame(MachineOnRequestGuard::SOURCE_PICKED, (int) WorkOrder::query()->latest('id')->value('machine_source'));
    }

    public function test_only_who_edits_sites_turns_the_setting_on_and_the_site_shows_it(): void
    {
        $site = $this->makeSite();

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $this->putJson("/api/v1/sites/{$site->id}/industrial-settings", ['require_machine_scan' => true])->assertForbidden();

        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $this->putJson("/api/v1/sites/{$site->id}/industrial-settings", ['require_machine_scan' => true])
            ->assertOk()->assertJsonPath('data.require_machine_scan', true);
        $this->assertTrue((bool) $site->fresh()->require_machine_scan);
        $this->assertDatabaseHas('system_logs', ['action' => 'site_industrial_settings_updated', 'subject_id' => $site->id]);

        $this->getJson("/api/v1/sites/{$site->id}")->assertOk()->assertJsonPath('data.require_machine_scan', true);
    }
}
