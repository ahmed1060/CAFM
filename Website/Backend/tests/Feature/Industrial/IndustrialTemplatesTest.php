<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MeterReadingSourceEnum;
use App\Enums\UserRoleEnum;
use App\Exports\AssetTemplateExport;
use App\Exports\PpmPlanTemplateExport;
use App\Imports\AssetTemplateImport;
use App\Imports\PpmPlanTemplateImport;
use App\Models\Asset;
use App\Models\AssetMeterReading;
use App\Models\AssetPpmSchedule;
use App\Models\PpmPlan;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * V7 / CAFM Industrial, S6: the asset and PPM plan templates carry the industrial fields.
 */
class IndustrialTemplatesTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-13 10:00:00');
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param  list<array<string, mixed>>  $rows  column letter => value
     */
    private function sheet(string $title, array $rows): string
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle($title);
        $sheet->setCellValue('A1', 'header');
        foreach ($rows as $i => $row) {
            foreach ($row as $col => $value) {
                $sheet->setCellValueExplicit($col.($i + 2), $value, is_numeric($value) && ! is_string($value)
                    ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC
                    : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
        $path = storage_path('app/temp/s6_test_'.uniqid().'.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        (new Xlsx($book))->save($path);
        $this->files[] = $path;

        return $path;
    }

    private function assetRow(string $serial, string $name, array $industrial = []): array
    {
        return array_merge(['A' => $serial, 'B' => $name, 'C' => $name], $industrial);
    }

    public function test_industrial_rows_load_in_any_order_under_the_s1_rules(): void
    {
        $site = $this->makeSite();
        $this->makeLine($site, 'L1');
        $file = $this->sheet('Assets', [
            $this->assetRow('M1-C1', 'Seaming roll', ['N' => 'Industrial', 'O' => 'Component', 'P' => 'M1-U1']),
            $this->assetRow('M1-U1', 'Seaming head', ['N' => 'Industrial', 'O' => 'Unit', 'P' => 'M1']),
            $this->assetRow('M1', 'Can Seamer', ['N' => 'Industrial', 'O' => 'Machine', 'Q' => 'L1', 'R' => 'Can line', 'S' => '8', 'T' => 'A', 'U' => 15230, 'V' => '2026-12-10']),
            $this->assetRow('F1', 'Office AC'),
            $this->assetRow('BAD1', 'Wrong unit', ['N' => 'Industrial', 'O' => 'Unit', 'P' => 'M1-C1']),
            $this->assetRow('BAD2', 'No line', ['N' => 'Industrial', 'O' => 'Machine', 'Q' => 'L9']),
            $this->assetRow('', 'No serial', ['N' => 'Industrial', 'O' => 'Machine']),
        ]);

        $result = app(AssetTemplateImport::class)->import($file, ['site_id' => $site->id]);

        $this->assertCount(4, $result['created']);
        $this->assertEqualsCanonicalizing([6, 7, 8], collect($result['errors'])->pluck('row')->all());
        $machine = Asset::query()->where('serial_number', 'M1')->sole();
        $unit = Asset::query()->where('serial_number', 'M1-U1')->sole();
        $component = Asset::query()->where('serial_number', 'M1-C1')->sole();
        $this->assertSame(
            [AssetDomainEnum::INDUSTRIAL, IndustrialLevelEnum::MACHINE, 'Can line', 8, 'A'],
            [(int) $machine->asset_domain, (int) $machine->industrial_level, $machine->line_area, (int) $machine->line_position, $machine->criticality]
        );
        $this->assertSame([$machine->id, $unit->id], [(int) $unit->parent_id, (int) $component->parent_id]);
        $this->assertSame(AssetDomainEnum::FACILITY, (int) Asset::query()->where('serial_number', 'F1')->value('asset_domain'));

        $reading = AssetMeterReading::query()->sole();
        $this->assertSame(
            [$machine->id, 15230.0, MeterReadingSourceEnum::IMPORTED, '2026-12-10'],
            [(int) $reading->asset_id, $reading->reading, $reading->source, $reading->read_at->toDateString()]
        );
    }

    public function test_chunks_run_out_of_order_make_each_asset_once(): void
    {
        $site = $this->makeSite();
        $file = $this->sheet('Assets', [
            $this->assetRow('M2', 'Filler', ['N' => 'Industrial', 'O' => 'Machine']),
            $this->assetRow('M2-U1', 'Filler valve block', ['N' => 'Industrial', 'O' => 'Unit', 'P' => 'M2']),
        ]);
        $import = app(AssetTemplateImport::class);

        $second = $import->import($file, ['site_id' => $site->id], 3, 3); // the unit's chunk first: it makes its machine too
        $first = $import->import($file, ['site_id' => $site->id], 2, 2);  // the machine's own row: already made, no error

        $this->assertSame([[], []], [$second['errors'], $first['errors']]);
        $this->assertSame(2, Asset::query()->count());
    }

    public function test_an_old_file_without_the_new_columns_loads_as_before(): void
    {
        $site = $this->makeSite();
        $file = $this->sheet('Assets', [['A' => 'OLD-1', 'B' => 'Pump', 'C' => 'Pump', 'L' => 'Operational']]);

        $result = app(AssetTemplateImport::class)->import($file, ['site_id' => $site->id]);

        $this->assertSame([], $result['errors']);
        $this->assertSame(AssetDomainEnum::FACILITY, (int) Asset::query()->where('serial_number', 'OLD-1')->value('asset_domain'));
    }

    public function test_ppm_plan_rows_carry_the_machine_schedule_and_last_done(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $this->makeUser(UserRoleEnum::SUPERVISOR, $site);
        $this->makeDepartment($site);
        // Phase 1 (P1-34): an asset in column G needs a checklist in the row that covers it.
        $checklist = \App\Models\Checklist::query()->create([
            'site_id' => $site->id,
            'asset_id' => $machine->id,
            'name' => ['en' => 'Seamer checks', 'ar' => 'Seamer checks'],
            'frequency' => \App\Enums\FrequencyEnum::MONTHLY,
        ]);
        $checklist->sites()->syncWithoutDetaching([$site->id]);
        $file = $this->sheet('PPM Plans', [
            ['B' => 'Seamer 500 h or 1 month', 'C' => 'Seamer 500 h', 'D' => 'Monthly', 'E' => 'Active', 'F' => '2026-12-01', 'K' => 'Maintenance',
                // Merge decision #9: K is Phase 1's Department, the machine columns are L-O.
                'G' => $machine->serial_number, 'H' => $checklist->id, 'L' => 500, 'M' => 1, 'N' => '2026-11-20', 'O' => 14900],
            ['B' => 'Classic', 'C' => 'Classic', 'D' => 'Monthly', 'E' => 'Active', 'F' => '2026-12-20', 'K' => 'Maintenance'],
        ]);

        $result = app(PpmPlanTemplateImport::class)->import($file, ['site_id' => $site->id]);

        $this->assertSame([], $result['errors']);
        $plan = PpmPlan::query()->where('name->en', 'Seamer 500 h or 1 month')->sole();
        $this->assertSame([500, 1, null, '2026-12-01'], [$plan->hours_interval, $plan->calendar_every, $plan->next_due, $plan->start_date->toDateString()]);
        $row = AssetPpmSchedule::query()->where('ppm_plan_id', $plan->id)->sole();
        $this->assertSame(
            ['2026-11-20', 14900.0, 15400.0, '2026-12-20'],
            [$row->last_done_at->toDateString(), $row->last_done_hours, $row->due_hours, $row->due_date->toDateString()]
        );
        $this->assertNotNull(PpmPlan::query()->where('name->en', 'Classic')->value('next_due'));
    }

    public function test_a_machine_schedule_row_without_a_checklist_is_refused(): void
    {
        // Owner decision (Dec 22): a plan counted per machine needs a checklist (column H).
        $site = $this->makeSite();
        $this->makeUser(UserRoleEnum::SUPERVISOR, $site);
        $this->makeDepartment($site);
        $file = $this->sheet('PPM Plans', [
            ['B' => 'Seamer 500 h', 'C' => 'Seamer 500 h', 'D' => 'Monthly', 'E' => 'Active', 'F' => '2026-12-01', 'K' => 'Maintenance', 'L' => 500],
            ['B' => 'Classic', 'C' => 'Classic', 'D' => 'Monthly', 'E' => 'Active', 'F' => '2026-12-20', 'K' => 'Maintenance'],
        ]);

        $result = app(PpmPlanTemplateImport::class)->import($file, ['site_id' => $site->id]);

        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('needs a checklist', $result['errors'][0]['message']);
        $this->assertFalse(PpmPlan::query()->where('name->en', 'Seamer 500 h')->exists());
        $this->assertTrue(PpmPlan::query()->where('name->en', 'Classic')->exists());
    }

    public function test_the_templates_have_the_new_columns(): void
    {
        $assets = IOFactory::load(app(AssetTemplateExport::class)->build())->getSheetByName('Assets');
        $plans = IOFactory::load(app(PpmPlanTemplateExport::class)->build())->getSheetByName('PPM Plans');

        $this->assertStringStartsWith('Asset Domain', (string) $assets->getCell('N1')->getValue());
        $this->assertStringStartsWith('Counter Reading Date', (string) $assets->getCell('V1')->getValue());
        $this->assertStringStartsWith('Every (running hours', (string) $plans->getCell('L1')->getValue());
        $this->assertStringStartsWith('Last done hours', (string) $plans->getCell('O1')->getValue());
    }
}
