<?php

namespace Tests\Feature\Incidents;

use App\Enums\AssetDomainEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\IncidentTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\UserRoleEnum;
use App\Imports\IncidentTemplateImport;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Incident;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Industrial\IndustrialTestHelpers;
use Tests\TestCase;

/**
 * CLS-05 (IC-12): one list of incident types, each carrying its classification, and an optional
 * machine (Industrial only), building and floor on the incident.
 */
class IncidentTypeAndLinksTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->site = $this->makeSite('Plant', SiteDomainEnum::BOTH);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $this->site));
    }

    /** @param  array<string, mixed>  $extra */
    private function report(array $extra = []): TestResponse
    {
        return $this->postJson('/api/v1/incidents', array_merge([
            'site_id' => $this->site->id,
            'title' => 'Something happened',
            'type' => IncidentTypeEnum::SLIP,
            'severity' => IncidentSeverityEnum::MINOR,
        ], $extra));
    }

    /** @param  array<string, mixed>  $extra */
    private function oldIncident(array $extra = []): Incident
    {
        return Incident::query()->create(array_merge([
            'site_id' => $this->site->id,
            'title' => 'Saved before IC-12',
            'type' => 'Broken tile',
            'classification' => IncidentClassificationEnum::ENVIRONMENT,
            'severity' => IncidentSeverityEnum::MINOR,
            'incident_number' => 'OLD-1',
            'status' => IncidentStatusEnum::REPORTED,
        ], $extra));
    }

    public function test_the_type_sets_the_classification_whatever_is_sent_beside_it(): void
    {
        foreach (IncidentTypeEnum::classificationMap() as $type => $classification) {
            if ($classification === null) {
                continue;
            }
            $this->report(['type' => $type])->assertCreated()->assertJsonPath('data.classification', $classification);
        }

        // The finding's own example: a theft filed under Environment by mistake.
        $this->report(['type' => 'Theft', 'classification' => IncidentClassificationEnum::ENVIRONMENT])
            ->assertCreated()
            ->assertJsonPath('data.classification', IncidentClassificationEnum::SECURITY);
    }

    public function test_other_asks_for_its_classification_and_free_text_is_refused(): void
    {
        $this->report(['type' => 'Other'])->assertUnprocessable()->assertJsonValidationErrors('classification');
        $this->report(['type' => 'Other', 'classification' => IncidentClassificationEnum::SECURITY])
            ->assertCreated()
            ->assertJsonPath('data.classification', IncidentClassificationEnum::SECURITY);
        $this->report(['type' => 'Whatever I like', 'classification' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('type');
    }

    public function test_changing_the_type_changes_the_classification(): void
    {
        $id = $this->report()->json('data.id');

        $this->putJson("/api/v1/incidents/{$id}", ['type' => 'Leak', 'classification' => IncidentClassificationEnum::PERSONNEL])
            ->assertOk()
            ->assertJsonPath('data.classification', IncidentClassificationEnum::EQUIPMENT_ASSET);
        // The classification alone can't move away from the type.
        $this->putJson("/api/v1/incidents/{$id}", ['classification' => IncidentClassificationEnum::SECURITY])
            ->assertOk()
            ->assertJsonPath('data.classification', IncidentClassificationEnum::EQUIPMENT_ASSET);
    }

    public function test_an_old_incident_keeps_its_free_text_type_and_its_classification(): void
    {
        $free = $this->oldIncident();
        $this->putJson("/api/v1/incidents/{$free->id}", ['type' => 'Broken tile', 'status' => IncidentStatusEnum::RESOLVED])
            ->assertOk()
            ->assertJsonPath('data.type', 'Broken tile')
            ->assertJsonPath('data.classification', IncidentClassificationEnum::ENVIRONMENT);
        $this->putJson("/api/v1/incidents/{$free->id}", ['type' => 'Another free text'])
            ->assertUnprocessable()->assertJsonValidationErrors('type');

        // A theft once filed under Personnel stays so while only its status moves,
        // and takes the right one when it is sent.
        $theft = $this->oldIncident(['type' => 'Theft', 'classification' => IncidentClassificationEnum::PERSONNEL, 'incident_number' => 'OLD-2']);
        $this->putJson("/api/v1/incidents/{$theft->id}", [
            'type' => 'Theft',
            'classification' => IncidentClassificationEnum::PERSONNEL,
            'status' => IncidentStatusEnum::RESOLVED,
        ])->assertOk()->assertJsonPath('data.classification', IncidentClassificationEnum::PERSONNEL);
        $this->putJson("/api/v1/incidents/{$theft->id}", ['classification' => IncidentClassificationEnum::SECURITY])
            ->assertOk()->assertJsonPath('data.classification', IncidentClassificationEnum::SECURITY);
    }

    /** @return array<string, array{string, string, int, string}> */
    public static function phoneWordings(): array
    {
        return [
            'a type' => ['Theft', 'Theft', IncidentClassificationEnum::SECURITY, 'Theft'],
            'an old label' => ['Equipment Asset', 'Equipment Failure', IncidentClassificationEnum::EQUIPMENT_ASSET, 'Equipment Asset'],
            'an old label, personnel' => ['Personnel', 'Safety Incident', IncidentClassificationEnum::PERSONNEL, 'Personnel'],
            'an old number' => ['3', 'Environmental', IncidentClassificationEnum::ENVIRONMENT, 'Environmental'],
            'other wording' => ['Something else', 'Other', IncidentClassificationEnum::PERSONNEL, 'Something else'],
        ];
    }

    #[DataProvider('phoneWordings')]
    public function test_new_and_old_app_builds_both_get_a_type_and_its_classification(string $sent, string $type, int $classification, string $title): void
    {
        $this->postJson('/api/v1/mobile/incidents', [
            'incident_type' => $sent,
            'severity' => IncidentSeverityEnum::MINOR,
            'description' => 'From the phone',
        ])->assertCreated()
            ->assertJsonPath('data.type', $type)
            ->assertJsonPath('data.classification', $classification)
            ->assertJsonPath('data.title', $title);
    }

    public function test_the_phone_sends_a_classification_for_other_and_a_machine(): void
    {
        $machine = $this->makeMachine($this->site);

        $this->postJson('/api/v1/mobile/incidents', [
            'incident_type' => 'Other',
            'classification' => IncidentClassificationEnum::PROPERTY_DAMAGE,
            'asset_id' => $machine->id,
            'severity' => IncidentSeverityEnum::MINOR,
            'description' => 'From the phone',
        ])->assertCreated()
            ->assertJsonPath('data.classification', IncidentClassificationEnum::PROPERTY_DAMAGE)
            ->assertJsonPath('data.asset.serial_number', $machine->serial_number);
    }

    public function test_only_an_industrial_machine_of_the_same_site_can_be_linked(): void
    {
        $machine = $this->makeMachine($this->site);
        $chiller = $this->makeAsset($this->site, ['asset_domain' => AssetDomainEnum::FACILITY]);
        $elsewhere = $this->makeMachine($this->makeSite('Plant B'));

        $id = $this->report(['asset_id' => $machine->id])->assertCreated()
            ->assertJsonPath('data.asset.id', $machine->id)
            ->json('data.id');
        $this->report(['asset_id' => $chiller->id])->assertUnprocessable()->assertJsonValidationErrors('asset_id');
        $this->report(['asset_id' => $elsewhere->id])->assertUnprocessable()->assertJsonValidationErrors('asset_id');

        $this->getJson("/api/v1/incidents?asset_id={$machine->id}")->assertOk()->assertJsonCount(1, 'data');

        // The machine moved to another plant: the incident can still be closed, and unlinked.
        $machine->forceFill(['site_id' => $elsewhere->site_id])->saveQuietly();
        $this->putJson("/api/v1/incidents/{$id}", ['asset_id' => $machine->id, 'status' => IncidentStatusEnum::CLOSED])
            ->assertOk()->assertJsonPath('data.asset_id', $machine->id);
        $this->putJson("/api/v1/incidents/{$id}", ['asset_id' => null])->assertOk()->assertJsonPath('data.asset_id', null);
    }

    public function test_building_and_floor_belong_together_and_to_the_site(): void
    {
        $building = Building::factory()->create(['site_id' => $this->site->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $other = Building::factory()->create(['site_id' => $this->site->id]);
        $elsewhere = Building::factory()->create(['site_id' => $this->makeSite('Plant B')->id]);

        $id = $this->report(['building_id' => $building->id, 'floor_id' => $floor->id])->assertCreated()
            ->assertJsonPath('data.building.id', $building->id)
            ->assertJsonPath('data.floor.id', $floor->id)
            ->json('data.id');
        $this->report(['building_id' => $elsewhere->id])->assertUnprocessable()->assertJsonValidationErrors('building_id');
        $this->report(['floor_id' => $floor->id])->assertUnprocessable()->assertJsonValidationErrors('floor_id');
        $this->report(['building_id' => $other->id, 'floor_id' => $floor->id])->assertUnprocessable()->assertJsonValidationErrors('floor_id');

        // A new building without a floor drops the old building's floor.
        $this->putJson("/api/v1/incidents/{$id}", ['building_id' => $other->id])->assertOk()
            ->assertJsonPath('data.building_id', $other->id)
            ->assertJsonPath('data.floor_id', null);
    }

    public function test_moving_an_incident_to_another_site_drops_what_belonged_to_the_old_one(): void
    {
        $machine = $this->makeMachine($this->site);
        $building = Building::factory()->create(['site_id' => $this->site->id]);
        $id = $this->report(['asset_id' => $machine->id, 'building_id' => $building->id])->json('data.id');
        $plantB = $this->makeSite('Plant B');

        $superAdmin = User::factory()->create(['current_site_id' => $this->site->id]);
        $superAdmin->assignRole(UserRoleEnum::SUPER_ADMIN);
        Sanctum::actingAs($superAdmin);

        $this->putJson("/api/v1/incidents/{$id}", ['site_id' => $plantB->id, 'asset_id' => $machine->id])
            ->assertUnprocessable()->assertJsonValidationErrors('asset_id');
        $this->putJson("/api/v1/incidents/{$id}", ['site_id' => $plantB->id])->assertOk()
            ->assertJsonPath('data.site_id', $plantB->id)
            ->assertJsonPath('data.asset_id', null)
            ->assertJsonPath('data.building_id', null);
    }

    public function test_the_machine_list_for_an_incident_holds_only_industrial_machines(): void
    {
        $machine = $this->makeMachine($this->site);
        $chiller = $this->makeAsset($this->site, ['asset_domain' => AssetDomainEnum::FACILITY]);

        $this->assertSame([$machine->id], $this->getJson('/api/v1/assets/options?for=incident')->assertOk()
            ->assertJsonPath('meta.industrial_only', true)->json('data.*.id'));
        $this->getJson("/api/v1/assets/lookup?id={$chiller->id}&for=incident")->assertNotFound();
        // A request still lists both.
        $this->getJson('/api/v1/assets/options')->assertOk()->assertJsonCount(2, 'data');

        // Someone who may report incidents but not requests gets the machines and nothing more.
        $reporter = User::factory()->create(['current_site_id' => $this->site->id]);
        $reporter->givePermissionTo(PermissionEnum::INCIDENTS_CREATE);
        $reporter->assignedSites()->syncWithoutDetaching([$this->site->id => ['is_primary' => true, 'joined_at' => now()]]);
        Sanctum::actingAs($reporter);
        $this->assertSame([$machine->id], $this->getJson('/api/v1/assets/options')->assertOk()->json('data.*.id'));
    }

    public function test_the_import_needs_a_classification_only_for_other(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Incidents');
        $sheet->fromArray([
            ['Title', 'Type', 'Classification', 'Severity'],
            ['No classification', 'Fire', null, 'Minor'],
            ['An old file', 'Theft', 'Environment', 'Minor'],
            ['Other, filled', 'Other', 'Security', 'Minor'],
            ['Other, empty', 'Other', null, 'Minor'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'inc').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        try {
            $result = app(IncidentTemplateImport::class)->import($path, ['site_id' => $this->site->id]);
        } finally {
            @unlink($path);
        }

        $this->assertCount(3, $result['created']);
        $this->assertSame([5], array_column($result['errors'], 'row'));
        $this->assertSame([
            'No classification' => IncidentClassificationEnum::PROPERTY_DAMAGE,
            'An old file' => IncidentClassificationEnum::SECURITY,
            'Other, filled' => IncidentClassificationEnum::SECURITY,
        ], Incident::query()->orderBy('id')->pluck('classification', 'title')->all());
    }
}
