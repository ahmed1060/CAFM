<?php

namespace App\Imports;

use App\Enums\AssetStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Imports\Support\IndustrialAssetRows;
use App\Services\AssetService;
use App\Support\ActiveExists;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AssetTemplateImport
{
    use ImportsRowRange;

    /** Template columns: A=Serial, B=Name EN, C=Name AR, D=Category (EN|AR), E=Manufacturer, F=Model, G=Location, H=Install Date, I=Warranty, J=Last Maint, K=Next Maint, L=Status, M=Service Class. Site ID from form data only.
     *  V7 / CAFM Industrial (S6): N=Asset Domain, O=Level, P=Parent Serial, Q=Line Code, R=Line Area, S=Line Position, T=Criticality, U=Counter Reading, V=Counter Reading Date. */
    private const SHEET_NAME = 'Assets';

    /** Column indices that contain dates (Excel serial) */
    private const DATE_COLUMNS = [7, 8, 9, 10, 21]; // H, I, J, K, V

    /**
     * @var array<string, int>
     */
    private array $statusLabelMap;

    /**
     * @var array<string, int>
     */
    private array $serviceClassLabelMap;

    public function __construct(
        private AssetService $assetService,
        private IndustrialAssetRows $industrialRows
    ) {
        $this->statusLabelMap = $this->buildLabelMap(AssetStatusEnum::labels());
        $this->serviceClassLabelMap = $this->buildLabelMap(ServiceClassEnum::labels());
    }

    /**
     * Import assets from the uploaded template file.
     *
     * @param  string $filePath
     * @param  array{site_id?: int} $options
     * @return array{created: array<int, array{id: int, serial_number: string, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options = [], ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();

        $created = [];
        $errors = [];
        $rowNumber = 2;
        $highestRow = $sheet->getHighestDataRow();
        [$fromRow, $toRow] = $this->rowLoopBounds($highestRow, 2, $chunkStartRow, $chunkEndRow);

        for ($row = $fromRow; $row <= $toRow; $row++) {
            $rowData = $this->readRow($sheet, $row);
            if ($this->isEmptyRow($rowData)) {
                continue;
            }

            $data = $this->mapRowToAssetData($rowData, $options['site_id'] ?? null);
            if (isset($options['site_id'])) {
                $data['site_id'] = $options['site_id'];
            }

            // V7 / CAFM Industrial (S6): industrial rows (and any row with N-V filled) go through the S1 rules.
            if ($this->industrialRows->isIndustrialRow($rowData)) {
                try {
                    $result = $this->industrialRows->import($sheet, $row, $rowData, $data, $options, $this);
                    if ($result['created']) {
                        $created[] = ['id' => $result['asset']->id, 'serial_number' => $result['asset']->serial_number, 'row' => $row];
                    }
                    foreach ($result['warnings'] as $warning) {
                        $errors[] = ['row' => $row, 'message' => $warning];
                    }
                    foreach ($result['early'] as $early) { // parents made before their own row
                        $created[] = ['id' => $early['asset']->id, 'serial_number' => $early['asset']->serial_number, 'row' => $early['row']];
                        foreach ($early['warnings'] as $warning) {
                            $errors[] = ['row' => $early['row'], 'message' => $warning];
                        }
                    }
                } catch (\Illuminate\Validation\ValidationException $e) {
                    $errors[] = ['row' => $row, 'message' => implode(' ', $e->validator->errors()->all())];
                } catch (\Throwable $e) {
                    $errors[] = ['row' => $row, 'message' => $e->getMessage()];
                }
                $rowNumber++;

                continue;
            }

            $validator = Validator::make($data, $this->validationRules());
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode(' ', $validator->errors()->all()),
                ];
                $rowNumber++;

                continue;
            }

            try {
                $asset = $this->assetService->create($validator->validated(), false);
                $created[] = [
                    'id' => $asset->id,
                    'serial_number' => $asset->serial_number,
                    'row' => $rowNumber,
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => $e->getMessage(),
                ];
            }

            $rowNumber++;
        }

        return ['created' => $created, 'errors' => $errors];
    }

    public function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row): array
    {
        $values = [];
        $colIndex = 0;
        foreach (range('A', 'W') as $col) {
            $coord = $col . $row;
            if (in_array($colIndex, self::DATE_COLUMNS, true)) {
                $values[] = $this->getCellFormattedValue($sheet, $coord);
            } else {
                $values[] = $this->getCellValue($sheet, $coord);
            }
            $colIndex++;
        }

        return $values;
    }

    private function getCellValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): mixed
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return $value->getPlainText();
        }

        return $value;
    }

    private function getCellFormattedValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): string
    {
        $cell = $sheet->getCell($coordinate);
        $value = $cell->getValue();
        if ($value === null || $value === '') {
            return '';
        }
        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return trim($value->getPlainText());
        }
        if (is_numeric($value)) {
            $floatVal = (float) $value;
            if ($floatVal >= 1 && $floatVal <= 1000000) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($floatVal);

                    return $dt->format('Y-m-d');
                } catch (\Throwable) {
                }
            }
        }

        return trim((string) $value);
    }

    private function isEmptyRow(array $rowData): bool
    {
        $trimmed = array_map(function ($v) {
            return is_scalar($v) ? trim((string) $v) : $v;
        }, $rowData);

        return implode('', $trimmed) === '';
    }

    public function mapRowToAssetData(array $row, ?int $siteId = null): array
    {
        $serialNumber = $this->trim($row[0]);
        $nameEn = $this->trim($row[1]);
        $nameAr = $this->trim($row[2]);
        $categoryId = $this->mapCategoryId($row[3] ?? null, $siteId);
        $manufacturer = $this->trim($row[4]);
        $model = $this->trim($row[5]);
        $locationDetails = $this->trim($row[6]);
        $installationDate = $this->parseDate($row[7]);
        $warrantyExpiry = $this->parseDate($row[8]);
        $lastMaintenanceDate = $this->parseDate($row[9]);
        $nextMaintenanceDate = $this->parseDate($row[10]);
        $status = $this->mapEnumValue($row[11] ?? null, $this->statusLabelMap, AssetStatusEnum::all());
        $serviceClass = $this->mapEnumValue($row[12] ?? null, $this->serviceClassLabelMap, ServiceClassEnum::all());

        $data = [
            'serial_number' => $serialNumber ?: null,
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr,
            ],
            'category_id' => $categoryId,
            'manufacturer' => $manufacturer ?: null,
            'model' => $model ?: null,
            'location_details' => $locationDetails ?: null,
            'installation_date' => $installationDate,
            'warranty_expiry' => $warrantyExpiry,
            'last_maintenance_date' => $lastMaintenanceDate,
            'next_maintenance_date' => $nextMaintenanceDate,
            'status' => $status,
            'service_class' => $serviceClass,
        ];

        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    private function mapCategoryId(mixed $raw, ?int $siteId): ?int
    {
        $int = $this->toInt($raw);
        if ($int !== null) {
            return $int;
        }

        $label = $this->trim($raw);
        if ($label === '') {
            return null;
        }

        $parts = array_map('trim', explode('|', $label, 2));
        $en = $parts[0] ?? '';
        $ar = $parts[1] ?? '';

        if ($en === '' && $ar === '') {
            return null;
        }

        // CC-27: two branches of the tree may hold the same name; the site's own one comes first.
        $categories = fn () => \App\Models\AssetCategory::query()->when($siteId, fn ($query) => $query->orderByRaw(
            'exists (select 1 from asset_category_site where asset_category_site.asset_category_id = asset_categories.id and asset_category_site.site_id = ?) desc',
            [$siteId]
        ))->orderBy('id');

        // Prefer exact EN+AR match when both exist, but allow matching either language
        // to support inputs like "Plumbing | سباكة" even if only one side matches DB.
        if ($en !== '' && $ar !== '') {
            $exact = $categories()
                ->where('name->en', $en)
                ->where('name->ar', $ar)
                ->value('id');

            if ($exact) {
                return (int) $exact;
            }
        }

        return $categories()
            ->where(function ($q) use ($en, $ar) {
                if ($en !== '') {
                    $q->orWhere('name->en', $en);
                }
                if ($ar !== '') {
                    $q->orWhere('name->ar', $ar);
                }
            })
            ->value('id');
    }

    private function trim(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
    }

    private function toInt(mixed $v): ?int
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return (int) $v;
        }

        return null;
    }

    private function parseDate(string $s): ?string
    {
        if ($s === '') {
            return null;
        }
        $ts = strtotime($s);
        if ($ts === false) {
            return null;
        }

        return date('Y-m-d', $ts);
    }

    private function buildLabelMap(array $labels): array
    {
        $map = [];
        foreach ($labels as $value => $label) {
            $key = strtolower(trim($label));
            if ($key !== '') {
                $map[$key] = (int) $value;
            }
        }

        return $map;
    }

    private function mapEnumValue(mixed $raw, array $labelMap, array $allowedValues): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            $int = (int) $raw;

            return in_array($int, $allowedValues, true) ? $int : null;
        }

        $key = strtolower(trim((string) $raw));

        return $labelMap[$key] ?? null;
    }

    public function validationRules(): array
    {
        return [
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'serial_number')->whereNull('deleted_at')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', ActiveExists::live('asset_categories')],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'site_id' => ['nullable', 'integer', ActiveExists::live('sites')],
            'location_details' => ['nullable', 'string', 'max:255'],
            'installation_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'last_maintenance_date' => ['nullable', 'date'],
            'next_maintenance_date' => ['nullable', 'date'],
            'status' => ['nullable', 'integer', Rule::in(AssetStatusEnum::all())],
            'service_class' => ['nullable', 'integer', Rule::in(ServiceClassEnum::all())],
        ];
    }
}
