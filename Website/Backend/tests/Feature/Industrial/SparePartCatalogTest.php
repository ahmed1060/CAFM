<?php

namespace Tests\Feature\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Imports\SparePartTemplateImport;
use App\Models\Asset;
use App\Models\AssetSparePart;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartStock;
use App\Models\SparePartSupplier;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * V7 parts catalog (owner, Dec 23). Industrial only: a machine's parts list, filled from the V7
 * file or the form under the machine, behind spare_parts.manage; an Industrial work order takes
 * its parts from that list only; stock and min stock per part per site, empty meaning unknown;
 * several suppliers per part; test data that can be filled and removed again.
 *
 * Every file here is invented, in the same column layout as the client's file.
 */
class SparePartCatalogTest extends TestCase
{
    use IndustrialTestHelpers;
    use RefreshDatabase;

    /** The client's columns, in their order (names as in the file, values invented). */
    private const COLUMNS = ['Asset ID', 'Maker', 'Assembly No', 'Assembly group', 'Pos', 'Part number',
        'Description (EN)', 'Description (original)', 'Qty', 'Unit', 'Category (proposed)', 'Spare class',
        'Critical', 'Stock on hand', 'Min stock', 'Supplier'];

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
     * An invented parts file: two title rows, the header on row 3, then the rows given.
     *
     * @param  list<array<string, mixed>>  $rows  column name => value
     */
    private function partsFile(array $rows, string $sheet = 'Spare Parts', array $before = []): string
    {
        $book = new Spreadsheet();
        foreach ($before as $i => $name) {
            $other = $i === 0 ? $book->getActiveSheet() : $book->createSheet();
            $other->setTitle($name)->setCellValue('A1', 'Notes');
        }
        $ws = ($before === [] ? $book->getActiveSheet() : $book->createSheet())->setTitle($sheet);
        $ws->setCellValue('A1', 'Invented spare parts list for tests');
        $ws->fromArray(self::COLUMNS, null, 'A3');
        foreach ($rows as $i => $row) {
            $ws->fromArray(array_map(fn ($c) => $row[$c] ?? null, self::COLUMNS), null, 'A'.(4 + $i), true);
        }
        $path = sys_get_temp_dir().'/parts-test-'.Str::random(10).'.xlsx';
        (new Xlsx($book))->save($path);

        return $this->files[] = $path;
    }

    private function import(Site $site, string $file): array
    {
        return app(SparePartTemplateImport::class)->import($file, ['site_id' => $site->id]);
    }

    /** A machine whose Asset ID is given; its maker's serial is something else, so the file must match on the Asset ID. */
    private function machineWithAssetId(Site $site, string $assetId): Asset
    {
        $machine = $this->makeMachine($site);
        $machine->update(['asset_code' => $assetId, 'serial_number' => 'MAKER-'.Str::random(6)]);

        return $machine;
    }

    private function place(Asset $asset, string $partNumber, string $description = 'Bearing'): AssetSparePart
    {
        $user = User::factory()->create();

        return app(\App\Services\Industrial\SparePartCatalogService::class)
            ->addToMachine($asset, ['part_number' => $partNumber, 'description' => $description, 'maker' => 'MakerCo'], $user);
    }

    private function workOrder(Site $site, ?Asset $asset, ?User $technician = null, array $attrs = []): WorkOrder
    {
        $department = $this->makeDepartment($site, 'Maintenance '.Str::random(4));

        return WorkOrder::query()->create(array_merge([
            'site_id' => $site->id,
            'department_id' => $department->id,
            'asset_id' => $asset?->id,
            'service_type' => ServiceTypeEnum::CLEANING,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => 'Roll worn',
            'status' => WorkOrderStatusEnum::IN_PROGRESS,
            'assigned_to' => $technician?->id,
            'created_by' => User::factory()->create()->id,
            'wo_number' => 'WO-'.Str::upper(Str::random(8)),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
        ], $attrs));
    }

    // ---- The file ----------------------------------------------------------------------------

    public function test_the_file_fills_the_catalog_and_each_machines_list(): void
    {
        $site = $this->makeSite();
        $filler = $this->machineWithAssetId($site, 'M-100');
        $capper = $this->machineWithAssetId($site, 'M-200');
        // A Facility asset has no Asset ID, so its serial number finds nothing.
        $this->makeAsset($site, ['serial_number' => 'F-1', 'asset_domain' => AssetDomainEnum::FACILITY]);
        // A machine whose serial number is in the file but whose Asset ID is not.
        $this->makeMachine($site)->update(['serial_number' => 'S-9', 'asset_code' => 'OTHER-9']);

        $result = $this->import($site, $this->partsFile([
            ['Asset ID' => 'M-100', 'Maker' => 'MakerCo', 'Assembly No' => 'A1', 'Pos' => '10', 'Part number' => '0-900-11',
                'Description (EN)' => 'Seal ring', 'Qty' => 2, 'Unit' => 'pcs', 'Critical' => 'Yes',
                'Stock on hand' => 5, 'Min stock' => 2, 'Supplier' => 'Supplier One'],
            // The same part on a second machine: one catalog part, two places.
            ['Asset ID' => 'M-200', 'Maker' => 'makerco ', 'Assembly No' => 'B7', 'Pos' => '3', 'Part number' => '0-900-11',
                'Description (EN)' => 'Seal ring', 'Qty' => 'as required'],
            ['Asset ID' => 'M-100', 'Maker' => 'OtherMaker', 'Part number' => 'X-55', 'Description (EN)' => 'Belt',
                'Stock on hand' => 'lots'],
            ['Asset ID' => 'NOPE', 'Part number' => 'Z-1', 'Description (EN)' => 'Nothing'],
            ['Asset ID' => 'F-1', 'Part number' => 'Z-2', 'Description (EN)' => 'Facility pump part'],
            ['Asset ID' => 'S-9', 'Part number' => 'Z-3', 'Description (EN)' => 'Found by serial'],
        ]));

        $this->assertCount(3, $result['created']);
        $messages = collect($result['errors'])->pluck('message', 'row');
        $this->assertStringContainsString('Stock on hand', $messages[6]);
        $this->assertStringContainsString('No asset with Asset ID "NOPE"', $messages[7]);
        $this->assertStringContainsString('No asset with Asset ID "F-1"', $messages[8]);
        $this->assertStringContainsString('No asset with Asset ID "S-9"', $messages[9]);

        $this->assertSame(2, SparePart::query()->count());
        $seal = SparePart::query()->where('part_number', '0-900-11')->sole();
        $this->assertSame($site->company_id, $seal->company_id);
        $this->assertSame([$filler->id, $capper->id], $seal->places()->orderBy('asset_id')->pluck('asset_id')->all());

        $onFiller = AssetSparePart::query()->where(['asset_id' => $filler->id, 'spare_part_id' => $seal->id])->sole();
        $this->assertSame([2.0, true], [$onFiller->quantity, $onFiller->is_critical]);
        $onCapper = AssetSparePart::query()->where(['asset_id' => $capper->id, 'spare_part_id' => $seal->id])->sole();
        $this->assertNull($onCapper->quantity);
        $this->assertStringContainsString('(Qty: as required)', $onCapper->note);

        $stock = SparePartStock::query()->where(['spare_part_id' => $seal->id, 'site_id' => $site->id])->sole();
        $this->assertSame([5.0, 2.0, false], [$stock->quantity_on_hand, $stock->min_stock, $stock->is_test_data]);
        $this->assertSame(['Supplier One'], $seal->suppliers()->pluck('name')->all());

        // The belt's bad stock value was not saved: its stock stays unknown, not zero.
        $belt = SparePart::query()->where('part_number', 'X-55')->sole();
        $this->assertSame(0, $belt->stocks()->count());
    }

    public function test_an_empty_cell_in_a_later_file_keeps_the_stored_value_and_loading_twice_adds_nothing(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-100');
        $row = ['Asset ID' => 'M-100', 'Maker' => 'MakerCo', 'Assembly No' => 'A1', 'Pos' => '10', 'Part number' => 'P-1',
            'Description (EN)' => 'Seal ring', 'Stock on hand' => 5, 'Min stock' => 2];

        $this->import($site, $this->partsFile([$row]));
        $this->import($site, $this->partsFile([$row]));
        $this->import($site, $this->partsFile([array_merge($row, ['Stock on hand' => null, 'Min stock' => 3])]));

        $this->assertSame([1, 1], [SparePart::query()->count(), AssetSparePart::query()->count()]);
        $stock = SparePartStock::query()->sole();
        $this->assertSame([5.0, 3.0], [$stock->quantity_on_hand, $stock->min_stock]);
    }

    public function test_an_old_file_does_not_put_back_parts_that_were_issued_since(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-1');
        $file = $this->partsFile([['Asset ID' => 'M-1', 'Part number' => 'P-1', 'Description (EN)' => 'Bearing', 'Stock on hand' => 5, 'Min stock' => 1]]);
        $this->import($site, $file);
        $part = SparePart::query()->sole();
        app(\App\Services\Industrial\StockService::class)->receive($part, $site->id, 2, 'PO-1', null, null);

        $newer = $this->partsFile([['Asset ID' => 'M-1', 'Part number' => 'P-1', 'Description (EN)' => 'Bearing', 'Stock on hand' => 5, 'Min stock' => 3]]);
        $result = $this->import($site, $newer);

        $stock = SparePartStock::query()->sole();
        $this->assertSame([7.0, 3.0], [$stock->quantity_on_hand, $stock->min_stock]);
        $this->assertStringContainsString('stock on hand was not changed', implode(' ', array_column($result['errors'], 'message')));
    }

    public function test_a_file_without_the_two_needed_columns_is_refused(): void
    {
        $site = $this->makeSite();
        $book = new Spreadsheet();
        $book->getActiveSheet()->setTitle('Spare Parts')->fromArray(['Machine', 'Item'], null, 'A1');
        $path = $this->files[] = sys_get_temp_dir().'/parts-test-'.Str::random(10).'.xlsx';
        (new Xlsx($book))->save($path);

        $result = $this->import($site, $path);

        $this->assertSame([], $result['created']);
        $this->assertStringContainsString('"Asset ID" column', $result['errors'][0]['message']);
    }

    public function test_the_sheet_is_found_in_any_capitals_or_by_its_header(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-100');
        $row = [['Asset ID' => 'M-100', 'Part number' => 'P-1', 'Description (EN)' => 'Seal']];

        $result = $this->import($site, $this->partsFile($row, ' spare PARTS', ['Cover']));
        $this->assertCount(1, $result['created']);

        // Renamed, and not the first sheet: found because its header has Asset ID and Part number.
        $result = $this->import($site, $this->partsFile([['Asset ID' => 'M-100', 'Part number' => 'P-2', 'Description (EN)' => 'Belt']], 'Sheet1 (2)', ['Readme', 'Legend']));
        $this->assertCount(1, $result['created']);
        $this->assertSame('Sheet1 (2)', SparePartTemplateImport::sheetFor($this->files[1])['name']);
    }

    public function test_chunks_read_their_rows_from_one_cache_file_and_give_the_same_result(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-100');
        $rows = [];
        for ($i = 1; $i <= 30; $i++) {
            $rows[] = ['Asset ID' => 'M-100', 'Part number' => 'P-'.$i, 'Description (EN)' => 'Part '.$i, 'Qty' => $i];
        }
        $rows[9] = []; // an empty row in the middle is skipped
        $file = $this->partsFile($rows);
        $import = app(SparePartTemplateImport::class);

        // Rows 4 to 33; chunks as the queue plans them, from row 2.
        $created = [];
        foreach ([[2, 11], [12, 21], [22, 31], [32, 41]] as [$from, $to]) {
            $created = array_merge($created, $import->import($file, ['site_id' => $site->id], $from, $to)['created']);
        }

        $this->assertCount(29, $created);
        $this->assertSame(array_values(array_diff(range(4, 33), [13])), array_column($created, 'row'));
        $this->assertSame(29, AssetSparePart::query()->count());
        $this->assertCount(1, glob($this->cacheDir.'/spare-parts-*.csv'));
        $this->assertEqualsWithDelta(30.0, AssetSparePart::query()->whereHas('sparePart', fn ($q) => $q->where('part_number', 'P-30'))->value('quantity'), 0.001);
    }

    public function test_units_are_mapped_and_an_unknown_unit_is_kept_as_written(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-100');

        $this->import($site, $this->partsFile([
            ['Asset ID' => 'M-100', 'Part number' => 'P-1', 'Description (EN)' => 'Part', 'Unit' => 'Stk.'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-2', 'Description (EN)' => 'Part', 'Unit' => 'PCE'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-3', 'Description (EN)' => 'Part', 'Unit' => 'Satz'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-4', 'Description (EN)' => 'Part', 'Unit' => 'MTR'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-5', 'Description (EN)' => 'Part', 'Unit' => 'Roll'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-6', 'Description (EN)' => 'Part'],
        ]));

        $units = AssetSparePart::query()->with('sparePart')->get()
            ->mapWithKeys(fn ($p) => [$p->sparePart->part_number => $p->unit ?? $p->sparePart->unit])->all();
        $this->assertSame(['P-1' => 'pcs', 'P-2' => 'pcs', 'P-3' => 'set', 'P-4' => 'm', 'P-5' => 'Roll', 'P-6' => null], $units);
    }

    public function test_rows_that_land_on_a_place_already_on_the_machine_are_reported(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-100');
        $same = ['Asset ID' => 'M-100', 'Assembly No' => 'A1', 'Pos' => '10', 'Part number' => 'P-1', 'Description (EN)' => 'Seal'];

        $result = $this->import($site, $this->partsFile([$same + ['Qty' => 1], $same + ['Qty' => 4], $same + ['Qty' => 2]]));

        $this->assertCount(3, $result['created']);
        $this->assertSame(1, AssetSparePart::query()->count());
        $merged = collect($result['errors'])->firstWhere('kind', 'merged');
        $this->assertSame([2, 5], [$merged['count'], $merged['row']]);
        $this->assertEqualsWithDelta(2.0, AssetSparePart::query()->value('quantity'), 0.001);

        $this->artisan('spare-parts:import', ['file' => $this->partsFile([$same, $same]), '--site' => $site->id])
            ->expectsOutputToContain('updated a place already on the machine')
            ->assertSuccessful();
    }

    public function test_the_import_command_loads_the_file_and_prints_counts(): void
    {
        $site = $this->makeSite();
        $this->machineWithAssetId($site, 'M-100');
        $file = $this->partsFile([
            ['Asset ID' => 'M-100', 'Part number' => 'P-1', 'Description (EN)' => 'Seal'],
            ['Asset ID' => 'M-100', 'Part number' => 'P-2', 'Description (EN)' => 'Belt'],
            ['Asset ID' => 'NOPE', 'Part number' => 'P-3', 'Description (EN)' => 'Gear'],
        ]);

        $this->artisan('spare-parts:import', ['file' => $file, '--site' => $site->id])
            ->expectsOutputToContain('Rows saved')
            ->doesntExpectOutputToContain('Gear')
            ->assertSuccessful();

        $this->assertSame(2, AssetSparePart::query()->count());
    }

    public function test_the_web_import_needs_the_permission(): void
    {
        $site = $this->makeSite();
        $file = new \Illuminate\Http\UploadedFile($this->partsFile([]), 'parts.xlsx', null, null, true);

        Sanctum::actingAs($this->makeUser(UserRoleEnum::ADMIN, $site));
        $this->post('/api/v1/parts-catalog/import', ['file' => $file, 'site_id' => $site->id], ['Accept' => 'application/json'])
            ->assertForbidden();
        $this->getJson('/api/v1/parts-catalog/template')->assertForbidden();
    }

    // ---- The form under the machine -----------------------------------------------------------

    public function test_only_a_role_with_the_permission_adds_parts_under_a_machine_and_only_on_industrial(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $unit = $this->makeChild($machine, IndustrialLevelEnum::UNIT);
        $facility = $this->makeAsset($site, ['asset_domain' => AssetDomainEnum::FACILITY]);
        $body = ['part_number' => 'P-9', 'maker' => 'MakerCo', 'description' => 'Gear', 'quantity' => 1,
            'is_critical' => true, 'quantity_on_hand' => 4, 'min_stock' => 1];

        // Only super admin has it after the migration; the owner gives it to other roles himself.
        Sanctum::actingAs($this->makeUser(UserRoleEnum::ADMIN, $site));
        $this->postJson("/api/v1/assets/{$machine->id}/spare-parts", $body)->assertForbidden();
        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));
        $this->postJson("/api/v1/assets/{$machine->id}/spare-parts", $body)->assertForbidden();

        $manager = $this->makeUser(UserRoleEnum::SUPER_ADMIN, $site);
        Sanctum::actingAs($manager);
        $placeId = $this->postJson("/api/v1/assets/{$machine->id}/spare-parts", $body + ['asset_id' => $unit->id])
            ->assertCreated()
            ->assertJsonPath('data.asset_id', $unit->id)
            ->assertJsonPath('data.is_critical', true)
            ->assertJsonPath('data.stock.quantity_on_hand', 4)
            ->assertJsonPath('data.stock.below_min', false)
            ->json('data.id');
        $this->postJson("/api/v1/assets/{$facility->id}/spare-parts", $body)->assertStatus(422);
        $this->postJson("/api/v1/assets/{$machine->id}/spare-parts", $body + ['asset_id' => $facility->id])->assertStatus(422);

        // The machine's list holds its units' parts; a Facility asset has no list.
        $this->getJson("/api/v1/assets/{$machine->id}/spare-parts")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.can_manage', true);
        $this->getJson("/api/v1/assets/{$facility->id}/spare-parts")->assertOk()
            ->assertJsonCount(0, 'data')->assertJsonPath('meta.industrial', false);

        // On the form, an empty stock value means unknown.
        $this->patchJson("/api/v1/asset-spare-parts/{$placeId}", ['quantity_on_hand' => null, 'min_stock' => 2])
            ->assertOk()->assertJsonPath('data.stock.quantity_on_hand', null)->assertJsonPath('data.stock.min_stock', 2)
            ->assertJsonPath('data.stock.below_min', false);

        $this->deleteJson("/api/v1/asset-spare-parts/{$placeId}")->assertOk();
        $this->assertSame(0, AssetSparePart::query()->count());
        $this->assertSame(1, SparePart::query()->count(), 'The catalog part stays when it is taken off a machine.');
    }

    public function test_another_sites_machine_says_nothing(): void
    {
        $site = $this->makeSite('Plant A');
        $other = $this->makeSite('Plant B');
        $place = $this->place($this->makeMachine($other), 'P-1');
        $admin = $this->makeUser(UserRoleEnum::ADMIN, $site);
        $admin->givePermissionTo(PermissionEnum::SPARE_PARTS_MANAGE);
        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/assets/{$place->asset_id}/spare-parts")->assertForbidden();
        $this->deleteJson("/api/v1/asset-spare-parts/{$place->id}")->assertForbidden();
        $this->getJson('/api/v1/parts-catalog')->assertOk()->assertJsonCount(0, 'data');
    }

    // ---- Catalog, stock and suppliers -----------------------------------------------------------

    public function test_the_machine_list_and_the_work_order_picker_page_and_search_on_the_server(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $catalog = app(\App\Services\Industrial\SparePartCatalogService::class);
        $user = User::factory()->create();
        for ($i = 1; $i <= 30; $i++) {
            $catalog->addToMachine($machine, ['part_number' => sprintf('P-%02d', $i), 'description' => $i === 7 ? 'Drive belt' : 'Seal '.$i,
                'maker' => 'MakerCo', 'assembly_no' => 'A'.($i % 3), 'assembly_group' => $i === 12 ? 'Conveyor head' : 'Frame', 'position' => (string) $i], $user);
        }
        $technician = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $order = $this->workOrder($site, $machine, $technician);
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));

        $this->getJson("/api/v1/assets/{$machine->id}/spare-parts")->assertOk()
            ->assertJsonCount(25, 'data')->assertJsonPath('pagination.total', 30)->assertJsonPath('pagination.last_page', 2);
        $this->getJson("/api/v1/assets/{$machine->id}/spare-parts?page=2&per_page=25")->assertOk()->assertJsonCount(5, 'data');
        $this->getJson("/api/v1/assets/{$machine->id}/spare-parts?search=belt")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.part_number', 'P-07');
        $this->getJson("/api/v1/assets/{$machine->id}/spare-parts?search=conveyor")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.part_number', 'P-12');
        $this->getJson("/api/v1/assets/{$machine->id}/spare-parts?per_page=500")->assertUnprocessable();

        $this->getJson("/api/v1/work-orders/{$order->id}/part-options?search=P-2&per_page=5")->assertOk()
            ->assertJsonCount(5, 'data')->assertJsonPath('pagination.total', 10);
    }

    public function test_the_catalog_counts_machines_not_places(): void
    {
        $site = $this->makeSite();
        $first = $this->makeMachine($site);
        $second = $this->makeMachine($site);
        $catalog = app(\App\Services\Industrial\SparePartCatalogService::class);
        $user = User::factory()->create();
        // The same part twice on the first machine (two positions) and once on the second.
        foreach ([[$first, '1'], [$first, '2'], [$second, '1']] as [$machine, $pos]) {
            $catalog->addToMachine($machine, ['part_number' => 'P-1', 'description' => 'Seal', 'maker' => 'MakerCo', 'position' => $pos], $user);
        }
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));

        $this->assertSame(3, AssetSparePart::query()->count());
        $this->getJson('/api/v1/parts-catalog')->assertOk()->assertJsonPath('data.0.machines_count', 2);
    }


    public function test_the_catalog_shows_stock_per_site_and_finds_parts_below_min_stock(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $low = $this->place($machine, 'LOW-1')->sparePart;
        $fine = $this->place($machine, 'OK-1')->sparePart;
        $this->place($machine, 'UNKNOWN-1');
        Sanctum::actingAs($this->makeUser(UserRoleEnum::SUPER_ADMIN, $site));

        $this->putJson("/api/v1/parts-catalog/{$low->id}/stock", ['site_id' => $site->id, 'quantity_on_hand' => 1, 'min_stock' => 3])
            ->assertOk();
        $this->putJson("/api/v1/parts-catalog/{$fine->id}/stock", ['site_id' => $site->id, 'quantity_on_hand' => 9, 'min_stock' => 3])
            ->assertOk();

        $all = $this->getJson("/api/v1/parts-catalog?site_id={$site->id}")->assertOk();
        $this->assertCount(3, $all->json('data'));
        $below = $this->getJson("/api/v1/parts-catalog?site_id={$site->id}&below_min=1")->assertOk();
        $this->assertSame(['LOW-1'], collect($below->json('data'))->pluck('part_number')->all());

        $this->postJson("/api/v1/parts-catalog/{$low->id}/suppliers", ['name' => 'Supplier One', 'lead_time' => '2 weeks'])->assertSuccessful();
        $this->postJson("/api/v1/parts-catalog/{$low->id}/suppliers", ['name' => 'Supplier Two', 'is_preferred' => true])->assertSuccessful();
        $this->postJson("/api/v1/parts-catalog/{$fine->id}/suppliers", ['name' => 'supplier one'])->assertSuccessful();
        $this->assertSame(2, Supplier::query()->count(), 'Suppliers are one list per company, found again by name.');
        $this->assertSame(2, $low->suppliers()->count());

        $one = Supplier::query()->where('name', 'Supplier One')->sole();
        $this->deleteJson("/api/v1/parts-catalog/{$low->id}/suppliers/{$one->id}")->assertOk();
        $this->assertSame(['Supplier Two'], $low->suppliers()->pluck('name')->all());

        Sanctum::actingAs($this->makeUser(UserRoleEnum::TECHNICIAN, $site));
        $this->getJson('/api/v1/parts-catalog')->assertForbidden();
    }

    // ---- Industrial work orders ----------------------------------------------------------------

    public function test_an_industrial_work_order_takes_parts_only_from_its_machines_list(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $component = $this->makeChild($this->makeChild($machine, IndustrialLevelEnum::UNIT), IndustrialLevelEnum::COMPONENT);
        $onComponent = $this->place($component, 'P-1', 'Seal ring');
        $elsewhere = $this->place($this->makeMachine($site), 'P-2');
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $wo = $this->workOrder($site, $machine, $tech);
        Sanctum::actingAs($tech);

        $options = $this->getJson("/api/v1/work-orders/{$wo->id}/part-options")->assertOk()
            ->assertJsonPath('meta.industrial', true);
        $this->assertSame([$onComponent->id], collect($options->json('data'))->pluck('id')->all());

        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'Anything', 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('asset_spare_part_id');
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['asset_spare_part_id' => $elsewhere->id, 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('asset_spare_part_id');
        $id = $this->postJson("/api/v1/work-orders/{$wo->id}/parts", [
            'asset_spare_part_id' => $onComponent->id, 'quantity' => 2, 'description' => 'Typed over', 'part_number' => 'TYPED',
        ])->assertCreated()->assertJsonPath('data.asset_id', $component->id)->json('data.id');

        $part = WorkOrderPart::query()->findOrFail($id);
        $this->assertSame([$onComponent->spare_part_id, 'P-1', 'Seal ring'], [$part->spare_part_id, $part->part_number, $part->description]);
    }

    public function test_an_industrial_request_with_no_machine_cannot_take_parts_yet(): void
    {
        $site = $this->makeSite();
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $wo = $this->workOrder($site, null, $tech, ['request_domain' => AssetDomainEnum::INDUSTRIAL]);
        Sanctum::actingAs($tech);

        $this->getJson("/api/v1/work-orders/{$wo->id}/part-options")->assertOk()
            ->assertJsonPath('meta.industrial', true)->assertJsonPath('meta.has_machine', false)->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'Belt', 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('asset_id');
    }

    public function test_the_older_free_text_endpoints_refuse_an_industrial_work_order(): void
    {
        $site = $this->makeSite();
        $manager = $this->makeUser(UserRoleEnum::SITE_MANAGER, $site);
        $wo = $this->workOrder($site, $this->makeMachine($site));
        Sanctum::actingAs($manager);

        $this->postJson("/api/v1/work-orders/{$wo->id}/spare-parts", ['part_name' => 'Filter', 'quantity' => 1])->assertStatus(422);
        $this->postJson("/api/v1/corrective-work-orders/{$wo->id}/spare-parts-requests", ['part_name' => 'Motor', 'quantity' => 1])
            ->assertStatus(422);
        $this->assertSame(0, WorkOrderPart::query()->count());
    }

    public function test_a_facility_work_order_keeps_free_text_parts_and_has_no_parts_list(): void
    {
        $site = $this->makeSite('Tower', \App\Enums\SiteDomainEnum::FACILITY);
        $pump = $this->makeAsset($site, ['asset_domain' => AssetDomainEnum::FACILITY]);
        $tech = $this->makeUser(UserRoleEnum::TECHNICIAN, $site);
        $wo = $this->workOrder($site, $pump, $tech);
        Sanctum::actingAs($tech);

        $this->getJson("/api/v1/work-orders/{$wo->id}/part-options")->assertOk()
            ->assertJsonPath('meta.industrial', false)->assertJsonCount(0, 'data');
        $this->postJson("/api/v1/work-orders/{$wo->id}/parts", ['description' => 'Filter', 'part_number' => 'F-1', 'quantity' => 1])
            ->assertCreated()->assertJsonPath('data.spare_part_id', null);
        $this->assertSame(['Filter'], WorkOrderPart::query()->pluck('description')->all());
    }

    // ---- Test data ----------------------------------------------------------------------------

    public function test_test_data_fills_only_what_is_missing_and_is_removed_again(): void
    {
        $site = $this->makeSite();
        $machine = $this->makeMachine($site);
        $parts = collect(range(1, 12))->map(fn ($i) => $this->place($machine, 'P-'.$i)->sparePart);
        $catalog = app(\App\Services\Industrial\SparePartCatalogService::class);
        // A real stock value and a real supplier, which the test data must leave alone.
        $catalog->saveStock($parts[5], $site->id, ['quantity_on_hand' => 50, 'min_stock' => 10]);
        $catalog->saveSupplier($parts[5], 'Real Supplier');

        $this->artisan('spare-parts:fill-test-data', ['--site' => $site->id])->assertSuccessful();

        $stocks = SparePartStock::query()->get()->keyBy('spare_part_id');
        $this->assertTrue($stocks[$parts[0]->id]->isBelowMinimum(), 'The first part is always below min stock.');
        $this->assertFalse($stocks->has($parts[1]->id), 'The second part is always left unknown.');
        $this->assertSame([50.0, 10.0, false], [$stocks[$parts[5]->id]->quantity_on_hand, $stocks[$parts[5]->id]->min_stock, $stocks[$parts[5]->id]->is_test_data]);
        $this->assertTrue($stocks->reject(fn ($s) => $s->spare_part_id === $parts[5]->id)->every(fn ($s) => $s->is_test_data));
        $this->assertSame(['Real Supplier'], $parts[5]->suppliers()->pluck('name')->all());
        $this->assertTrue(SparePartSupplier::query()->where('spare_part_id', '!=', $parts[5]->id)->get()->every(fn ($l) => $l->is_test_data));
        $this->assertSame(11, SparePartSupplier::query()->where('is_test_data', true)->distinct()->count('spare_part_id'));

        // Running it twice makes no more rows.
        $before = [SparePartStock::query()->count(), SparePartSupplier::query()->count(), Supplier::query()->count()];
        $this->artisan('spare-parts:fill-test-data', ['--site' => $site->id])->assertSuccessful();
        $this->assertSame($before, [SparePartStock::query()->count(), SparePartSupplier::query()->count(), Supplier::query()->count()]);

        $this->artisan('spare-parts:clear-test-data')->assertSuccessful();

        $this->assertSame([$parts[5]->id], SparePartStock::query()->pluck('spare_part_id')->all());
        $this->assertSame(['Real Supplier'], Supplier::query()->pluck('name')->all());
        $this->assertSame(1, SparePartSupplier::query()->count());
        $this->assertSame(12, SparePart::query()->count(), 'The parts themselves are never test data.');
    }

    public function test_the_test_data_commands_refuse_to_run_on_production(): void
    {
        $site = $this->makeSite();
        $this->place($this->makeMachine($site), 'P-1');
        $this->app['env'] = 'production';

        $this->artisan('spare-parts:fill-test-data', ['--site' => $site->id])->assertFailed();
        $this->artisan('spare-parts:clear-test-data')->assertFailed();

        $this->assertSame([0, 0], [SparePartStock::query()->count(), Supplier::query()->count()]);
    }
}
