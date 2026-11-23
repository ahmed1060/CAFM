<?php

namespace Tests\Feature\Imports;

use App\Enums\CompanyTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Imports\FloorTemplateImport;
use App\Imports\UnitTemplateImport;
use App\Models\Building;
use App\Models\Company;
use App\Models\Floor;
use App\Models\Site;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class FloorUnitNameResolveImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_floor_import_resolves_building_by_name_ignoring_label_id(): void
    {
        [$site, $building] = $this->createSiteWithBuilding('Building 1', 'مبنى 1');

        $path = $this->writeFloorsWorkbook([
            // Wrong ID (999) — must match by name to the real building.
            ['999 - Building 1 | مبنى 1', 'Ground Floor', 'الطابق الأرضي'],
        ]);

        $result = app(FloorTemplateImport::class)->import($path, ['site_id' => $site->id]);

        $this->assertSame([], $result['errors'], json_encode($result['errors']));
        $this->assertCount(1, $result['created']);
        $this->assertDatabaseHas('floors', [
            'building_id' => $building->id,
        ]);

        $floor = Floor::query()->find($result['created'][0]['id']);
        $this->assertSame('Ground Floor', $floor->getTranslation('name', 'en'));
        $this->assertSame('الطابق الأرضي', $floor->getTranslation('name', 'ar'));
    }

    public function test_unit_import_resolves_building_and_floor_by_name(): void
    {
        [$site, $building] = $this->createSiteWithBuilding('Building 2', 'مبنى 2');

        $floor = Floor::query()->create([
            'building_id' => $building->id,
            'name' => ['en' => 'Floor 1', 'ar' => 'الطابق 1'],
        ]);

        $path = $this->writeUnitsWorkbook([
            [
                '50 - Building 2 | مبنى 2',
                '80 - Floor 1 | الطابق 1',
                'Unit A',
                'وحدة أ',
                '',
                '',
                'U-A',
                'Active',
            ],
        ]);

        $result = app(UnitTemplateImport::class)->import($path, ['site_id' => $site->id]);

        $this->assertSame([], $result['errors'], json_encode($result['errors']));
        $this->assertCount(1, $result['created']);
        $this->assertDatabaseHas('units', [
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'unit_code' => 'U-A',
        ]);

        $unit = Unit::query()->find($result['created'][0]['id']);
        $this->assertSame('Unit A', $unit->getTranslation('name', 'en'));
    }

    public function test_floor_import_errors_when_building_name_not_found(): void
    {
        [$site] = $this->createSiteWithBuilding('Building 1', 'مبنى 1');

        $path = $this->writeFloorsWorkbook([
            ['1 - Missing Building | مبنى مفقود', 'Ground Floor', 'الطابق الأرضي'],
        ]);

        $result = app(FloorTemplateImport::class)->import($path, ['site_id' => $site->id]);

        $this->assertCount(0, $result['created']);
        $this->assertCount(1, $result['errors']);
        $this->assertStringContainsString('No building found matching name', $result['errors'][0]['message']);
    }

    /**
     * @return array{0: Site, 1: Building}
     */
    private function createSiteWithBuilding(string $en, string $ar): array
    {
        $company = Company::query()->create([
            'name' => 'Test Co',
            'type' => CompanyTypeEnum::CORPORATION,
        ]);

        $site = Site::query()->create([
            'company_id' => $company->id,
            'name' => ['en' => 'Site A', 'ar' => 'الموقع'],
            'status' => SiteStatusEnum::ACTIVE,
        ]);

        $building = Building::query()->create([
            'site_id' => $site->id,
            'name' => ['en' => $en, 'ar' => $ar],
        ]);

        return [$site, $building];
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $rows
     */
    private function writeFloorsWorkbook(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Floors');
        $sheet->fromArray(['Building', 'Name (EN)', 'Name (AR)', 'Description (EN)', 'Description (AR)'], null, 'A1');

        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray($row, null, 'A' . $r);
            $r++;
        }

        $path = storage_path('app/temp/test_floors_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function writeUnitsWorkbook(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Units');
        $sheet->fromArray([
            'Building', 'Floor', 'Name (EN)', 'Name (AR)',
            'Description (EN)', 'Description (AR)', 'Unit Code', 'Status',
        ], null, 'A1');

        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray($row, null, 'A' . $r);
            $r++;
        }

        $path = storage_path('app/temp/test_units_' . uniqid('', true) . '.xlsx');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
