<?php

namespace Tests\Feature\Industrial;

use App\Enums\ImportBatchType;
use App\Enums\UserRoleEnum;
use App\Imports\SparePartTemplateImport;
use App\Imports\Support\ImportChunkPlanner;
use App\Imports\Support\XlsxRowStream;
use App\Models\Asset;
use App\Models\AssetSparePart;
use App\Models\Site;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;
use ZipArchive;

/**
 * The parts file as the laptop run found it (2026-12-23): reading a large sheet row by row, the
 * choice of sheet, and "critical" on a workbook that holds a full list and a critical list.
 * All values are invented.
 */
class SparePartFileReadingTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    private const COLUMNS = ['Asset ID', 'Maker', 'Assembly No', 'Pos', 'Part number', 'Description (EN)', 'Qty', 'Unit', 'Critical'];

    /** @var list<string> */
    private array $files = [];

    private string $cacheDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->cacheDir = sys_get_temp_dir().'/parts-cache-'.Str::random(8);
        config(['imports.row_cache_path' => $this->cacheDir]);
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        foreach (glob($this->cacheDir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->cacheDir);
        parent::tearDown();
    }

    /**
     * A workbook with one sheet per entry: sheet name => rows (column name => value). A sheet given
     * as a string is a notes sheet with no parts header.
     *
     * @param  array<string, list<array<string, mixed>>|string>  $sheets
     */
    private function workbook(array $sheets): string
    {
        $book = new Spreadsheet();
        $first = true;
        foreach ($sheets as $name => $rows) {
            $ws = $first ? $book->getActiveSheet() : $book->createSheet();
            $first = false;
            $ws->setTitle($name);
            if (is_string($rows)) {
                $ws->setCellValue('A1', $rows);

                continue;
            }
            $ws->setCellValue('A1', 'Invented list for tests');
            $ws->fromArray(self::COLUMNS, null, 'A3');
            foreach ($rows as $i => $row) {
                $ws->fromArray(array_map(fn ($c) => $row[$c] ?? null, self::COLUMNS), null, 'A'.(4 + $i), true);
            }
        }
        $path = sys_get_temp_dir().'/parts-test-'.Str::random(10).'.xlsx';
        (new Xlsx($book))->save($path);

        return $this->files[] = $path;
    }

    private function machine(Site $site, string $assetId): Asset
    {
        $machine = $this->makeMachine($site);
        $machine->update(['asset_code' => $assetId, 'serial_number' => 'MAKER-'.Str::random(6)]);

        return $machine;
    }

    /** A full list of three parts and a critical list of one of them, as in the client's workbook. */
    private function fullAndCritical(): string
    {
        $full = [];
        foreach (['P-1' => 'Seal', 'P-2' => 'Belt', 'P-3' => 'Gear'] as $number => $name) {
            $full[] = ['Asset ID' => 'M-100', 'Part number' => $number, 'Description (EN)' => $name, 'Qty' => 1];
        }

        return $this->workbook([
            'Spare Parts' => $full,
            'Critical spares' => [['Asset ID' => 'M-100', 'Part number' => 'P-2', 'Description (EN)' => 'Belt', 'Qty' => 1]],
        ]);
    }

    /** @return array<string, bool> part number => critical */
    private function critical(): array
    {
        return AssetSparePart::query()->with('sparePart')->get()
            ->mapWithKeys(fn ($p) => [$p->sparePart->part_number => (bool) $p->is_critical])->sortKeys()->all();
    }

    // ---- Reading row by row ---------------------------------------------------------------------

    public function test_the_row_by_row_reader_gives_the_same_rows_as_the_old_reader(): void
    {
        $rich = new RichText();
        $rich->createText('Ball ');
        $rich->createTextRun('bearing')->getFont()?->setBold(true);
        $rows = [
            ['Asset ID' => 'M-100', 'Part number' => 'P-1', 'Description (EN)' => 'Seal ring', 'Qty' => 4, 'Unit' => 'Stk.'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-2', 'Description (EN)' => $rich, 'Qty' => 0.33, 'Unit' => 'MT'],
            ['Asset ID' => 'M-100', 'Part number' => 123456789012, 'Description (EN)' => 'Dichtung für Welle', 'Qty' => 4.54],
            [],
            ['Asset ID' => 'M-200', 'Part number' => '0012', 'Description (EN)' => "Line one\nline two", 'Qty' => 0.001, 'Critical' => 'x'],
            ['Asset ID' => 'M-200', 'Maker' => true, 'Part number' => 'P-5', 'Description (EN)' => '  spaced  ', 'Qty' => 1.5e20],
            ['Asset ID' => 'M-200', 'Part number' => 'P-6', 'Description (EN)' => 'كرسي تحميل', 'Qty' => -2],
        ];
        $file = $this->workbook(['Readme' => 'Notes', 'Spare Parts' => $rows]);
        $import = app(SparePartTemplateImport::class);
        $sheet = SparePartTemplateImport::sheetFor($file);
        $header = (fn () => $this->header($file))->call($import);

        $old = $import->rowsInBlocksForTest($file, $sheet, $header);
        $new = $import->rowsStreamedForTest($file, $sheet, $header);

        $this->assertSame(3, $header['row']);
        $this->assertCount(6, $new);
        $this->assertSame($old, $new);
        $this->assertSame('Ball bearing', $new[1][1][array_search('description', array_keys($header['columns']), true)]);
    }

    public function test_the_row_by_row_reader_handles_what_other_programs_write(): void
    {
        // Written by hand: inline strings, rows and cells with no address, rich and phonetic text in
        // the shared strings, a formula's saved value, true/false, and an absolute sheet path.
        $path = sys_get_temp_dir().'/parts-hand-'.Str::random(8).'.xlsx';
        $this->files[] = $path;
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Parts list" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="/xl/worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/></Relationships>');
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="3" uniqueCount="3"><si><t>Asset ID</t></si><si><r><rPr><b/></rPr><t>Part </t></r><r><t>number</t></r><rPh sb="0" eb="1"><t>XX</t></rPh></si><si><t>Seal_x000D_ring</t></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row><c t="s"><v>0</v></c><c t="s"><v>1</v></c><c t="inlineStr"><is><t>Description</t></is></c><c t="inlineStr"><is><t>Qty</t></is></c></row>'
            .'<row r="2"><c r="A2" t="inlineStr"><is><t>M-100</t></is></c><c r="B2"><v>4711</v></c><c r="C2" t="s"><v>2</v></c><c r="D2"><f>2*2</f><v>4</v></c></row>'
            .'<row r="3"/>'
            .'<row r="5"><c r="A5" t="str"><v>M-200</v></c><c r="B5" t="b"><v>1</v></c><c r="C5" t="inlineStr"><is><r><t>Ru</t></r><r><t>n</t></r></is></c><c r="D5"><v>0.33000000000000002</v></c></row>'
            .'</sheetData></worksheet>');
        $zip->close();

        $stream = new XlsxRowStream($path);
        $rows = iterator_to_array($stream->rows('Parts list'));

        $this->assertSame(['Parts list'], $stream->sheetNames());
        $this->assertSame([1, 2, 5], array_keys($rows));
        $this->assertSame(['A' => 'Asset ID', 'B' => 'Part number', 'C' => 'Description', 'D' => 'Qty'], $rows[1]);
        $this->assertSame(['A' => 'M-100', 'B' => 4711, 'C' => "Seal\rring", 'D' => 4], $rows[2]);
        $this->assertSame(['A' => 'M-200', 'B' => true, 'C' => 'Run', 'D' => 0.33], $rows[5]);
        $this->assertSame([1 => ['A' => 'Asset ID', 'B' => 'Part number']], iterator_to_array($stream->rows('Parts list', 1, ['A' => 1, 'B' => 1])));

        // And the import reads it: the header is found on row 1 of a sheet with another name.
        $site = $this->makeSite();
        $this->machine($site, 'M-100');
        $result = app(SparePartTemplateImport::class)->import($path, ['site_id' => $site->id]);
        $this->assertCount(1, $result['created']);
        $this->assertSame('4711', AssetSparePart::query()->with('sparePart')->first()->sparePart->part_number);
    }

    public function test_a_large_sheet_is_read_without_loading_the_whole_workbook(): void
    {
        $rows = [];
        for ($i = 1; $i <= 6000; $i++) {
            $rows[] = ['Asset ID' => 'M-100', 'Part number' => 'P-'.$i, 'Description (EN)' => 'Part number '.$i.' with a long enough name', 'Qty' => $i % 7];
        }
        $file = $this->workbook(['Spare Parts' => $rows]);
        $import = app(SparePartTemplateImport::class);
        $sheet = SparePartTemplateImport::sheetFor($file);
        $header = (fn () => $this->header($file))->call($import);

        gc_collect_cycles();
        $before = memory_get_usage();
        $count = 0;
        foreach ((new XlsxRowStream($file))->rows($sheet['name'], null, array_flip(array_values($header['columns']))) as $row) {
            $count++;
        }
        $used = memory_get_usage() - $before;

        $this->assertSame(6002, $count); // the title row, the header and 6,000 parts
        $this->assertLessThan(8 * 1024 * 1024, $used, 'The reader keeps only the shared strings and one row.');
    }

    // ---- Choosing the sheet ---------------------------------------------------------------------

    public function test_critical_on_a_workbook_with_a_full_and_a_critical_list_needs_the_sheet_named(): void
    {
        $site = $this->makeSite();
        $this->machine($site, 'M-100');
        $file = $this->fullAndCritical();
        $import = app(SparePartTemplateImport::class);

        // Refused, and nothing saved: before this, every part of the full list became critical.
        $result = $import->import($file, ['site_id' => $site->id, 'critical' => true]);
        $this->assertSame([], $result['created']);
        $this->assertStringContainsString('2 sheets of parts (Spare Parts, Critical spares)', $result['errors'][0]['message']);
        $this->assertSame(0, AssetSparePart::query()->count());

        // A normal import reads the full list and marks nothing critical.
        $this->assertCount(3, $import->import($file, ['site_id' => $site->id])['created']);
        $this->assertSame(['P-1' => false, 'P-2' => false, 'P-3' => false], $this->critical());

        // The critical sheet named (any capitals): only its part becomes critical.
        $result = $import->import($file, ['site_id' => $site->id, 'critical' => true, 'sheet' => 'critical SPARES']);
        $this->assertCount(1, $result['created']);
        $this->assertSame(['P-1' => false, 'P-2' => true, 'P-3' => false], $this->critical());

        // A sheet that isn't there.
        $result = $import->import($file, ['site_id' => $site->id, 'sheet' => 'Spares 2024']);
        $this->assertSame('The file has no sheet named "Spares 2024". Its sheets: Spare Parts, Critical spares.', $result['errors'][0]['message']);
    }

    public function test_critical_on_a_file_with_one_parts_sheet_still_needs_no_choice(): void
    {
        $site = $this->makeSite();
        $this->machine($site, 'M-100');
        // Like our template: the parts sheet and a help sheet.
        $file = $this->workbook([
            'Spare Parts' => [['Asset ID' => 'M-100', 'Part number' => 'P-1', 'Description (EN)' => 'Seal']],
            'How to fill' => 'Help text',
        ]);

        $this->assertCount(1, app(SparePartTemplateImport::class)->import($file, ['site_id' => $site->id, 'critical' => true])['created']);
        $this->assertSame(['P-1' => true], $this->critical());
    }

    public function test_the_command_asks_for_the_sheet_and_reads_the_one_given(): void
    {
        $site = $this->makeSite();
        $this->machine($site, 'M-100');
        $file = $this->fullAndCritical();

        $this->artisan('spare-parts:import', ['file' => $file, '--site' => $site->id, '--critical' => true])
            ->expectsOutputToContain('--sheet=')
            ->assertFailed();
        $this->assertSame(0, AssetSparePart::query()->count());

        $this->artisan('spare-parts:import', ['file' => $file, '--site' => $site->id, '--critical' => true, '--sheet' => 'Critical spares'])
            ->expectsOutputToContain('Critical spares')
            ->assertSuccessful();
        $this->assertSame(['P-2' => true], $this->critical());
    }

    public function test_the_web_form_lists_the_parts_sheets_and_the_import_checks_the_choice(): void
    {
        $site = $this->makeSite();
        $this->machine($site, 'M-100');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));
        $upload = fn () => new UploadedFile($this->fullAndCritical(), 'parts.xlsx', null, null, true);

        $this->post('/api/v1/parts-catalog/import/sheets', ['file' => $upload()], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.default', 'Spare Parts')
            ->assertJsonPath('data.sheets', [['name' => 'Spare Parts', 'rows' => 3], ['name' => 'Critical spares', 'rows' => 1]]);

        $this->post('/api/v1/parts-catalog/import', ['file' => $upload(), 'site_id' => $site->id, 'critical' => 1], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sheet');
        $this->post('/api/v1/parts-catalog/import', ['file' => $upload(), 'site_id' => $site->id, 'sheet' => 'Nope'], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sheet');

        $this->post('/api/v1/parts-catalog/import', ['file' => $upload(), 'site_id' => $site->id, 'critical' => 1, 'sheet' => 'Critical spares'], ['Accept' => 'application/json'])
            ->assertStatus(202);
    }

    public function test_the_queue_plans_its_chunks_on_the_chosen_sheet(): void
    {
        $full = [];
        for ($i = 1; $i <= 40; $i++) {
            $full[] = ['Asset ID' => 'M-100', 'Part number' => 'P-'.$i, 'Description (EN)' => 'Part'];
        }
        $file = $this->workbook(['Spare Parts' => $full, 'Critical' => [['Asset ID' => 'M-100', 'Part number' => 'P-1', 'Description (EN)' => 'Part']]]);
        $planner = app(ImportChunkPlanner::class);

        $last = fn (array $chunks) => end($chunks)['end'];
        $this->assertSame(43, $last($planner->planChunks($file, ImportBatchType::SPARE_PARTS)));
        $this->assertSame(4, $last($planner->planChunks($file, ImportBatchType::SPARE_PARTS, ['sheet' => 'Critical'])));
    }

    public function test_a_note_about_merged_rows_is_not_counted_as_an_error(): void
    {
        $user = \App\Models\User::factory()->create();
        $batch = \App\Models\ImportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'type' => ImportBatchType::SPARE_PARTS,
            'status' => \App\Enums\ImportBatchStatus::PROCESSING,
            'original_filename' => 'parts.xlsx',
        ]);

        app(\App\Services\ImportBatchCompletionService::class)->complete($batch, [
            'created' => [['id' => 1, 'row' => 4], ['id' => 1, 'row' => 5]],
            'errors' => [
                ['row' => 6, 'message' => 'Part number is empty.'],
                ['row' => 5, 'kind' => 'merged', 'count' => 1, 'message' => '1 rows went into a place already on the machine.'],
            ],
        ]);

        $this->assertSame(1, $batch->fresh()->result['error_count']);
        $this->assertCount(2, $batch->fresh()->result['errors']);
    }

    public function test_the_parts_actions_have_words_in_the_audit_trail(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (['work_order_part_added', 'work_order_part_status_changed', 'ppm_machine_count_restarted'] as $action) {
                $this->assertNotSame('system_logs.actions.'.$action, __('system_logs.actions.'.$action, [], $locale));
            }
        }
    }

    public function test_mt_is_read_as_metres(): void
    {
        $this->assertSame('m', SparePartTemplateImport::unit('MT'));
        $this->assertSame('m', SparePartTemplateImport::unit('mt.'));
        $this->assertSame('g', SparePartTemplateImport::unit('g'));
    }
}
