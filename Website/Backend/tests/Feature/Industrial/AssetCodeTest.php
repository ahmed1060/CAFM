<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\UserRoleEnum;
use App\Imports\AssetTemplateImport;
use App\Models\Asset;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * V7 parts catalog (owner, Dec 23): the machine's Asset ID (assets.asset_code) is its own field,
 * Industrial only, unique per site; the maker's serial number stays as it was.
 */
class AssetCodeTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function machinePayload(array $extra = []): array
    {
        return $this->payload(array_merge([
            'asset_domain' => AssetDomainEnum::INDUSTRIAL,
            'industrial_level' => IndustrialLevelEnum::MACHINE,
        ], $extra));
    }

    public function test_an_industrial_asset_takes_its_serial_as_asset_id_unless_one_is_given(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $plain = $this->postJson('/api/v1/assets', $this->machinePayload(['serial_number' => 'SN-1']))
            ->assertSuccessful();
        $this->assertSame('SN-1', $plain->json('data.asset_code'));
        $this->assertSame('SN-1', $plain->json('data.serial_number'));

        $given = $this->postJson('/api/v1/assets', $this->machinePayload(['serial_number' => 'MAKER-77', 'asset_code' => ' M-10 ']))
            ->assertSuccessful();
        $this->assertSame('M-10', $given->json('data.asset_code'));
        $this->assertSame('MAKER-77', $given->json('data.serial_number'));

        $this->putJson('/api/v1/assets/'.$given->json('data.id'), $this->machinePayload(['serial_number' => 'MAKER-77', 'asset_code' => 'M-11']))
            ->assertSuccessful()->assertJsonPath('data.asset_code', 'M-11');
    }

    public function test_the_asset_id_is_unique_per_site_only(): void
    {
        $site = $this->makeSite();
        $other = $this->makeSite('Plant B');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->postJson('/api/v1/assets', $this->machinePayload(['asset_code' => 'M-1']))->assertSuccessful();
        $this->postJson('/api/v1/assets', $this->machinePayload(['asset_code' => 'M-1']))
            ->assertStatus(422)->assertJsonValidationErrors('asset_code');

        $this->makeMachine($other)->update(['asset_code' => 'M-1']);
        $this->assertSame(2, Asset::query()->where('asset_code', 'M-1')->count());
    }

    public function test_a_facility_asset_has_no_asset_id(): void
    {
        $site = $this->makeSite();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPERVISOR, $site));

        $this->postJson('/api/v1/assets', $this->payload(['asset_code' => 'F-1']))
            ->assertStatus(422)->assertJsonValidationErrors('asset_code');

        $facility = $this->postJson('/api/v1/assets', $this->payload(['serial_number' => 'FAC-1']))->assertSuccessful();
        $this->assertNull($facility->json('data.asset_code'));
        $this->assertNull(Asset::query()->where('serial_number', 'FAC-1')->value('asset_code'));
    }

    public function test_the_migration_fills_industrial_assets_from_their_serial_and_leaves_facility_empty(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $kept = $this->makeMachine($site);
        $kept->update(['asset_code' => 'OWN-ID']);
        $facility = $this->makeAsset($site);
        DB::table('assets')->whereIn('id', [$machine->id, $facility->id])->update(['asset_code' => null]);

        $migration = require database_path('migrations/2026_12_23_110000_add_asset_code_to_assets_table.php');
        $migration->backfill();

        $this->assertSame($machine->serial_number, $machine->fresh()->asset_code);
        $this->assertSame('OWN-ID', $kept->fresh()->asset_code);
        $this->assertNull($facility->fresh()->asset_code);
        $this->assertSame(0, $migration->backfill());
    }

    public function test_the_asset_template_reads_the_asset_id_from_column_w(): void
    {
        $site = $this->makeSite();
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Assets');
        $sheet->setCellValue('A1', 'header');
        $rows = [
            ['A' => 'MAKER-1', 'B' => 'Filler', 'C' => 'Filler', 'N' => 'Industrial', 'O' => 'Machine', 'W' => 'M-20'],
            ['A' => 'MAKER-2', 'B' => 'Labeller', 'C' => 'Labeller', 'N' => 'Industrial', 'O' => 'Machine'],
            ['A' => 'FAC-9', 'B' => 'Office AC', 'C' => 'Office AC', 'W' => 'NOT-ALLOWED'],
        ];
        foreach ($rows as $i => $row) {
            foreach ($row as $col => $value) {
                $sheet->setCellValueExplicit($col.($i + 2), $value, DataType::TYPE_STRING);
            }
        }
        $path = storage_path('app/temp/asset_code_test_'.uniqid().'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        (new Xlsx($book))->save($path);
        $this->files[] = $path;

        $result = app(AssetTemplateImport::class)->import($path, ['site_id' => $site->id]);

        $this->assertSame('M-20', Asset::query()->where('serial_number', 'MAKER-1')->value('asset_code'));
        $this->assertSame('MAKER-2', Asset::query()->where('serial_number', 'MAKER-2')->value('asset_code'));
        $this->assertSame([4], collect($result['errors'])->pluck('row')->all());
        $this->assertNull(Asset::query()->where('serial_number', 'FAC-9')->first());
    }
}
