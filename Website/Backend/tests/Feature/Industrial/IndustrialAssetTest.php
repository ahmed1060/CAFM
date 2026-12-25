<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\UserRoleEnum;
use App\Models\Asset;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S1: asset domain (facility / industrial) and machine -> unit -> component.
 * See docs/v7/S1-asset-type.md.
 */
class IndustrialAssetTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_an_asset_created_as_before_is_a_facility_asset(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $response = $this->postJson('/api/v1/assets', $this->payload())->assertSuccessful();

        $this->assertSame(AssetDomainEnum::FACILITY, $response->json('data.asset_domain'));
        $this->assertSame('Facility', $response->json('data.asset_domain_label'));
        $this->assertNull($response->json('data.industrial_level'));
        $this->assertSame(AssetDomainEnum::FACILITY, (int) Asset::query()->latest('id')->first()->asset_domain);
    }

    public function test_a_row_without_the_column_set_defaults_to_facility(): void
    {
        $site = $this->makeSite();
        $asset = $this->makeAsset($site);

        $this->assertSame(AssetDomainEnum::FACILITY, (int) $asset->fresh()->asset_domain);
    }

    public function test_machine_unit_and_component_are_created_and_the_component_shows_its_machine_and_line(): void
    {
        $site = $this->makeSite();
        $line = $this->makeLine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $machineId = $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
            'production_line_id' => $line->id,
            'line_area' => 'Can line',
            'line_position' => 6,
            'criticality' => 'A',
        ]))->assertSuccessful()->json('data.id');

        $unitId = $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::UNIT,
            'parent_id' => $machineId,
        ]))->assertSuccessful()->json('data.id');

        $componentId = $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::COMPONENT,
            'parent_id' => $unitId,
            'criticality' => 'B',
        ]))->assertSuccessful()->json('data.id');

        $component = $this->getJson('/api/v1/assets/'.$componentId)->assertOk();
        $this->assertSame($machineId, $component->json('data.machine.id'));
        $this->assertSame($unitId, $component->json('data.parent.id'));
        $this->assertSame($line->id, $component->json('data.production_line_id'));
        $this->assertSame('L1', $component->json('data.production_line.code'));
        $this->assertSame('Can line', $component->json('data.line_area'));
        $this->assertSame('B', $component->json('data.criticality'));

        $machine = $this->getJson('/api/v1/assets/'.$machineId)->assertOk();
        $this->assertSame($site->company->name, $machine->json('data.site.company.name'), 'the page names the company of the site');
        $this->assertSame([$unitId], collect($machine->json('data.children'))->pluck('id')->all());
        $this->assertSame(6, $machine->json('data.line_position'));
    }

    public function test_a_facility_asset_refuses_industrial_fields(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->postJson('/api/v1/assets', $this->payload(['criticality' => 'A']))
            ->assertStatus(422)->assertJsonValidationErrors('criticality');

        $machine = $this->makeMachine($site);
        $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::FACILITY,
            'parent_id' => $machine->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }

    public function test_level_and_parent_rules(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);
        $component = $this->makeChild($unit, IndustrialLevelEnum::COMPONENT);
        $industrial = ['asset_domain' => AssetDomainEnum::INDUSTRIAL];

        // An industrial asset needs a level.
        $this->postJson('/api/v1/assets', $this->payload($industrial))
            ->assertStatus(422)->assertJsonValidationErrors('industrial_level');

        // A machine has no parent; a unit and a component need one.
        $this->postJson('/api/v1/assets', $this->payload($industrial + [
            'industrial_level' => IndustrialLevelEnum::MACHINE, 'parent_id' => $machine->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');
        $this->postJson('/api/v1/assets', $this->payload($industrial + [
            'industrial_level' => IndustrialLevelEnum::UNIT,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');

        // A unit's parent is a machine, never a unit or a component; nothing hangs under a component.
        $this->postJson('/api/v1/assets', $this->payload($industrial + [
            'industrial_level' => IndustrialLevelEnum::UNIT, 'parent_id' => $unit->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');
        $this->postJson('/api/v1/assets', $this->payload($industrial + [
            'industrial_level' => IndustrialLevelEnum::COMPONENT, 'parent_id' => $component->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');

        // The parent must be industrial.
        $facility = $this->makeAsset($site);
        $this->postJson('/api/v1/assets', $this->payload($industrial + [
            'industrial_level' => IndustrialLevelEnum::COMPONENT, 'parent_id' => $facility->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');
    }

    public function test_the_parent_and_the_line_must_be_on_the_same_site(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $otherMachine = $this->makeMachine($other);
        $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::UNIT,
            'parent_id' => $otherMachine->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('parent_id');

        $otherLine = $this->makeLine($other);
        $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
            'production_line_id' => $otherLine->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('production_line_id');
    }

    public function test_units_and_components_take_the_line_from_their_machine(): void
    {
        $site = $this->makeSite();
        $line = $this->makeLine($site);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $machine = $this->makeMachine($site, $line);

        $this->postJson('/api/v1/assets', $this->payload([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::UNIT,
            'parent_id' => $machine->id,
            'production_line_id' => $line->id,
            'line_position' => 2,
        ]))->assertStatus(422)->assertJsonValidationErrors(['production_line_id', 'line_position']);
    }

    public function test_an_asset_with_children_keeps_them(): void
    {
        $site = $this->makeSite();
        // Super admin: the only seeded role with assets.delete.
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);

        // It can't be deleted, turned into a facility asset, or moved to a level its children don't accept.
        $this->deleteJson('/api/v1/assets/'.$machine->id)
            ->assertStatus(422)->assertJsonValidationErrors('asset');
        $this->putJson('/api/v1/assets/'.$machine->id, ['asset_domain' => AssetDomainEnum::FACILITY])
            ->assertStatus(422)->assertJsonValidationErrors('asset_domain');
        $this->putJson('/api/v1/assets/'.$machine->id, ['industrial_level' => IndustrialLevelEnum::UNIT])
            ->assertStatus(422);

        $this->assertNotNull($machine->fresh());

        // A leaf can be deleted.
        $this->deleteJson('/api/v1/assets/'.$unit->id)->assertOk();
    }

    public function test_turning_an_industrial_leaf_into_a_facility_asset_clears_its_industrial_fields(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);
        $unit->update(['criticality' => 'C']);

        $this->putJson('/api/v1/assets/'.$unit->id, ['asset_domain' => AssetDomainEnum::FACILITY])->assertOk();

        $unit->refresh();
        $this->assertSame(AssetDomainEnum::FACILITY, (int) $unit->asset_domain);
        $this->assertNull($unit->parent_id);
        $this->assertNull($unit->industrial_level);
        $this->assertNull($unit->criticality);
    }

    public function test_an_update_that_does_not_send_the_domain_keeps_the_industrial_structure(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);

        $this->putJson('/api/v1/assets/'.$unit->id, ['manufacturer' => 'Krones'])->assertOk();

        $unit->refresh();
        $this->assertSame('Krones', $unit->manufacturer);
        $this->assertSame($machine->id, $unit->parent_id);
        $this->assertSame(IndustrialLevelEnum::UNIT, (int) $unit->industrial_level);
    }

    public function test_the_list_filters_by_domain_and_by_line_including_units_and_components(): void
    {
        $site = $this->makeSite();
        $line1 = $this->makeLine($site, 'L1', 1);
        $line2 = $this->makeLine($site, 'L2', 2);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $machine = $this->makeMachine($site, $line1);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);
        $component = $this->makeChild($unit, IndustrialLevelEnum::COMPONENT);
        $this->makeMachine($site, $line2);
        $this->makeAsset($site);

        $industrial = $this->getJson('/api/v1/assets?page=1&per_page=50&asset_domain='.AssetDomainEnum::INDUSTRIAL)->assertOk();
        $this->assertSame(4, $industrial->json('meta.total'));

        $facility = $this->getJson('/api/v1/assets?page=1&per_page=50&asset_domain='.AssetDomainEnum::FACILITY)->assertOk();
        $this->assertSame(1, $facility->json('meta.total'));

        $onLine1 = $this->getJson('/api/v1/assets?page=1&per_page=50&production_line_id='.$line1->id)->assertOk();
        $this->assertEqualsCanonicalizing(
            [$machine->id, $unit->id, $component->id],
            collect($onLine1->json('data'))->pluck('id')->all()
        );
    }
}
