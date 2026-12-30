<?php

namespace Tests\Feature\Imports;

use App\Enums\CompanyTypeEnum;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportBatchType;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Events\ImportBatchStatusUpdated;
use App\Exports\AssetTemplateExport;
use App\Imports\Support\SheetRows;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Company;
use App\Models\ImportBatch;
use App\Models\Incident;
use App\Models\Site;
use App\Models\User;
use App\Services\BuildingService;
use App\Services\ImportBatchCompletionService;
use App\Services\ImportBatchRunner;
use App\Services\QueuedImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

/** BE-14, PERF-05: the file is read once, and a row counts once however often it is imported. */
class ImportOnceTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $files = [];

    private User $admin;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config([
            'queue.import_sync' => true,
            'filesystems.imports_pending_disk' => 'local',
            'imports.row_cache_path' => sys_get_temp_dir() . '/import-once-' . Str::random(8),
        ]);
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create();
        $this->admin->assignRole(UserRoleEnum::SUPER_ADMIN);
        $company = Company::query()->create(['name' => 'Test Co', 'type' => CompanyTypeEnum::CORPORATION]);
        $this->site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site', 'ar' => 'Site'],
            'site_code' => 'S1',
            'status' => SiteStatusEnum::ACTIVE,
        ]);
    }

    public function test_the_folder_for_the_rows_is_set_without_an_env_line(): void
    {
        // The other tests set their own folder, so they would pass with the setting missing.
        $this->assertSame(storage_path('app/import-cache'), (require config_path('imports.php'))['row_cache_path']);
    }

    protected function tearDown(): void
    {
        foreach ([...$this->files, ...(glob(config('imports.row_cache_path') . '/*') ?: [])] as $file) {
            @unlink($file);
        }
        @rmdir(config('imports.row_cache_path'));
        parent::tearDown();
    }

    /** @param  list<list<mixed>>  $rows  row 2 on; an empty list is a blank row */
    private function workbook(string $sheet, array $rows, string $format = 'Xlsx'): string
    {
        $book = new Spreadsheet();
        $book->getActiveSheet()->setTitle($sheet)->setCellValue('A1', 'header');
        foreach ($rows as $i => $row) {
            foreach ($row as $column => $value) {
                $cell = $book->getActiveSheet()->getCell([$column + 1, $i + 2]);
                is_string($value) ? $cell->setValueExplicit($value) : $cell->setValue($value);
            }
        }
        $path = sys_get_temp_dir() . '/import-once-' . Str::random(8) . '.' . strtolower($format);
        IOFactory::createWriter($book, $format)->save($path);

        return $this->files[] = $path;
    }

    private function upload(string $path, string $type): ImportBatch
    {
        return app(QueuedImportService::class)
            ->queue(new UploadedFile($path, 'file.xlsx', null, null, true), $type, ['site_id' => $this->site->id], $this->admin->id)
            ->fresh();
    }

    /** @return list<list<string>> */
    private function buildings(string ...$names): array
    {
        return array_map(fn (string $name) => $name === '' ? [] : [$name, $name], $names);
    }

    public function test_the_same_file_twice_adds_nothing_and_a_corrected_file_adds_only_its_new_rows(): void
    {
        $file = $this->workbook('Buildings', $this->buildings('A', 'B', 'C'));

        $first = $this->upload($file, ImportBatchType::BUILDINGS);
        $this->assertSame([ImportBatchStatus::COMPLETED, 3, 0, 0], [$first->status, $first->result['created_count'], $first->result['error_count'], $first->result['already_imported_count']]);

        $again = $this->upload($file, ImportBatchType::BUILDINGS);
        $this->assertSame([0, 0, 3], [$again->result['created_count'], $again->result['error_count'], $again->result['already_imported_count']]);
        $this->assertSame('already_imported', $again->result['errors'][0]['kind']);

        $corrected = $this->upload($this->workbook('Buildings', $this->buildings('A', 'New', 'B', 'C')), ImportBatchType::BUILDINGS);
        $this->assertSame([1, 3], [$corrected->result['created_count'], $corrected->result['already_imported_count']]);
        $this->assertSame(4, Building::query()->count());
    }

    public function test_a_file_may_repeat_a_row_and_a_deleted_record_can_be_imported_again(): void
    {
        $file = $this->workbook('Buildings', $this->buildings('A', 'A'));
        $first = $this->upload($file, ImportBatchType::BUILDINGS);
        $this->assertSame(2, $first->result['created_count']);

        Building::query()->findOrFail($first->result['created'][1]['id'])->delete();
        $again = $this->upload($file, ImportBatchType::BUILDINGS);

        $this->assertSame([1, 1], [$again->result['created_count'], $again->result['already_imported_count']]);
        $this->assertSame(2, Building::query()->count());
    }

    public function test_a_chunk_that_stopped_half_way_goes_on_without_making_its_rows_twice(): void
    {
        $file = $this->workbook('Buildings', $this->buildings('A', 'B', 'C'));
        $batch = $this->batch(ImportBatchType::BUILDINGS);
        $runner = app(ImportBatchRunner::class);

        // The first try saved rows 2 and 3, and its job stopped before it reported them.
        $runner->runBatchChunk($batch, $file, 2, 3);
        $retry = $runner->runBatchChunk($batch, $file, 2, 4);

        $this->assertSame([2, 3, 4], array_column($retry['created'], 'row'));
        $this->assertSame([], $retry['errors']);
        $this->assertSame(3, Building::query()->count());
    }

    public function test_an_import_that_fails_reports_the_rows_it_saved(): void
    {
        $file = $this->workbook('Buildings', $this->buildings('A', 'B'));
        $batch = $this->batch(ImportBatchType::BUILDINGS);
        app(ImportBatchRunner::class)->runBatchChunk($batch, $file, 2, 3);

        app(ImportBatchCompletionService::class)->fail($batch, 'Chunk 1 failed.');

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/v1/import-batches/' . $batch->uuid)
            ->assertOk()
            ->assertJsonPath('import_batch.status', ImportBatchStatus::FAILED)
            ->assertJsonPath('import_batch.error_message', 'Chunk 1 failed.')
            ->assertJsonPath('import_batch.result.created_count', 2);
    }

    public function test_a_row_that_fails_is_not_recorded_and_can_be_tried_again(): void
    {
        $file = $this->workbook('Buildings', $this->buildings('A'));
        $batch = $this->batch(ImportBatchType::BUILDINGS);
        $this->mock(BuildingService::class)->shouldReceive('create')->once()->andThrow(new \RuntimeException('Lost connection.'));
        $failed = app(ImportBatchRunner::class)->runBatchChunk($batch, $file, 2, 2);
        $this->assertSame([[], 1], [$failed['created'], count($failed['errors'])]);
        $this->assertDatabaseCount('import_rows', 0);

        $this->forgetMock(BuildingService::class);
        $this->app->forgetInstance(BuildingService::class);
        $this->assertCount(1, app(ImportBatchRunner::class)->runBatchChunk($batch, $file, 2, 2)['created']);
    }

    public function test_an_asset_with_a_serial_is_noted_as_imported_and_errors_name_the_real_row(): void
    {
        $rows = [['00123', 'Pump', 'Pump'], [], ['X-1', '', ''], ['X-2', 'Fan', 'Fan']];
        $file = $this->workbook('Assets', $rows);

        $first = $this->upload($file, ImportBatchType::ASSETS);
        $this->assertSame([2, [4]], [$first->result['created_count'], array_column($first->result['errors'], 'row')]);
        $this->assertTrue(Asset::query()->where('serial_number', '00123')->exists());

        $again = $this->upload($file, ImportBatchType::ASSETS);
        $this->assertSame([0, 1, 2], [$again->result['created_count'], $again->result['error_count'], $again->result['already_imported_count']]);
        $this->assertSame(2, Asset::query()->count());
    }

    public function test_incidents_uploaded_again_are_not_reported_twice(): void
    {
        $file = $this->workbook('Incidents', [['Slip', 'Near Miss', 'Near Miss', 'Minor', '', 'Wet floor', '', '', '', '', '', '', 0, 0, '2026-12-20']]);

        $first = $this->upload($file, ImportBatchType::INCIDENTS);
        $this->assertSame([1, []], [$first->result['created_count'], $first->result['errors']]);
        $this->upload($file, ImportBatchType::INCIDENTS);

        $this->assertSame(1, Incident::query()->count());
    }

    public function test_the_shared_reader_gives_the_same_rows_for_xlsx_and_xls_and_cleans_up(): void
    {
        $rows = [['00123', 45000, 1.5], [], ['نص', true, '=1+1']];
        $read = function (string $path): array {
            $sheet = SheetRows::load($path, 'Assets')->getActiveSheet();

            return [
                SheetRows::highestRow($path, 'Assets'),
                array_keys(SheetRows::keys($path, 'Assets')),
                $sheet->getCell('A2')->getValue(),
                $sheet->getCell('B2')->getValue(),
                $sheet->getCell('C2')->getValue(),
                $sheet->getCell('A4')->getValue(),
                $sheet->getCell('B4')->getValue(),
                $sheet->getCell('C4')->getValue(),
            ];
        };
        $xlsx = $this->workbook('Assets', $rows);
        $expected = [4, [1, 2, 4], '00123', 45000, 1.5, 'نص', true, '=1+1'];

        $this->assertEquals($expected, $read($xlsx));
        $this->assertEquals($expected, $read($this->workbook('Assets', $rows, 'Xls')));
        $this->assertSame([2 => 1, 3 => 1], array_map(fn () => 1, SheetRows::keys($this->workbook('Assets', [['a'], ['a'], ['b']]), 'Assets', 2, 3)));

        SheetRows::forget($xlsx);
        $this->assertCount(2, glob(config('imports.row_cache_path') . '/*.jsonl'));
    }

    public function test_the_live_message_stays_small_and_says_when_it_was_cut(): void
    {
        $batch = $this->batch(ImportBatchType::BUILDINGS);
        $lines = fn (int $count, array $line) => array_map(fn (int $i) => ['row' => $i] + $line, range(1, $count));
        $batch->update(['status' => ImportBatchStatus::COMPLETED, 'result' => [
            'created_count' => 2000, 'error_count' => 500, 'already_imported_count' => 0,
            'created' => $lines(2000, ['id' => 1]),
            'errors' => $lines(500, ['message' => 'حقل الاسم مطلوب. The name field is required.']),
        ]]);

        $sent = (new ImportBatchStatusUpdated($batch))->broadcastWith();

        $this->assertLessThan(10_000, strlen(json_encode(json_encode($sent))));
        $this->assertTrue($sent['import_batch']['result']['errors_truncated']);
        $this->assertSame(2000, $sent['import_batch']['result']['created_count']);
        $this->assertNotEmpty($sent['import_batch']['result']['errors']);
    }

    public function test_code_columns_of_the_asset_template_are_text(): void
    {
        $path = $this->files[] = app(AssetTemplateExport::class)->build();
        $sheet = IOFactory::load($path)->getSheetByName('Assets');

        foreach (['A', 'F'] as $column) {
            $this->assertSame('@', $sheet->getStyle($column . ':' . $column)->getNumberFormat()->getFormatCode(), $column);
        }
        $this->assertSame('General', $sheet->getStyle('B5')->getNumberFormat()->getFormatCode());
    }

    private function batch(string $type): ImportBatch
    {
        return ImportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->admin->id,
            'type' => $type,
            'status' => ImportBatchStatus::PROCESSING,
            'options' => ['site_id' => $this->site->id],
        ]);
    }
}
