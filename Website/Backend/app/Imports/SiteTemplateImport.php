<?php

namespace App\Imports;

use App\Enums\ContractTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Services\SiteService;
use App\Support\ActiveExists;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class SiteTemplateImport
{
    use ImportsRowRange;

    private const SHEET_NAME = 'Sites';

    private const COL_COUNT = 18;

    /** @var array<string, int> */
    private array $siteTypeLabelMap;

    /** @var array<string, int> */
    private array $siteStatusLabelMap;

    /** @var array<string, int> */
    private array $contractTypeLabelMap;

    /** @var array<string, int> */
    private array $workingHoursTypeLabelMap;

    public function __construct(
        private SiteService $siteService
    ) {
        $this->siteTypeLabelMap = $this->buildLabelMap($this->siteTypeLabels());
        $this->siteStatusLabelMap = $this->buildLabelMap($this->siteStatusLabels());
        $this->contractTypeLabelMap = $this->buildLabelMap($this->contractTypeLabels());
        $this->workingHoursTypeLabelMap = $this->buildLabelMap($this->workingHoursTypeLabels());
    }

    /**
     * @param  array{company_id: int}  $options
     * @return array{created: array<int, array{id: int, site_code: ?string, row: int}>, errors: array<int, array{row: int, message: string}>}
     */
    public function import(string $filePath, array $options, ?int $chunkStartRow = null, ?int $chunkEndRow = null): array
    {
        $companyId = (int) $options['company_id'];

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName(self::SHEET_NAME) ?? $spreadsheet->getActiveSheet();

        $created = [];
        $errors = [];
        $highestRow = $sheet->getHighestDataRow();
        [$fromRow, $toRow] = $this->rowLoopBounds($highestRow, 2, $chunkStartRow, $chunkEndRow);

        for ($row = $fromRow; $row <= $toRow; $row++) {
            $rowData = $this->readRow($sheet, $row);
            if ($this->isEmptyRow($rowData)) {
                continue;
            }

            $data = $this->mapRowToSiteData($rowData);
            $data['company_id'] = $companyId;

            $validator = Validator::make($data, $this->validationRules($companyId));
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $row,
                    'message' => implode(' ', $validator->errors()->all()),
                ];

                continue;
            }

            try {
                $site = $this->siteService->create($validator->validated());
                $created[] = [
                    'id' => $site->id,
                    'site_code' => $site->site_code,
                    'row' => $row,
                ];
            } catch (\Throwable $e) {
                $errors[] = [
                    'row' => $row,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return ['created' => $created, 'errors' => $errors];
    }

    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row): array
    {
        $values = [];
        for ($c = 1; $c <= self::COL_COUNT; $c++) {
            $coord = Coordinate::stringFromColumnIndex($c) . $row;
            $values[] = in_array($c, [17, 18], true)
                ? $this->getCellTimeValue($sheet, $coord)
                : $this->getCellValue($sheet, $coord);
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

    private function getCellTimeValue(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $coordinate): string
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
            if ($floatVal >= 0 && $floatVal < 1) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($floatVal);

                    return $dt->format('H:i');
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

    /**
     * @return array<string, mixed>
     */
    private function mapRowToSiteData(array $row): array
    {
        $siteCode = $this->trim($row[0]);
        $nameEn = $this->trim($row[1]);
        $nameAr = $this->trim($row[2]);
        $clientEn = $this->trim($row[3]);
        $clientAr = $this->trim($row[4]);
        $siteType = $this->mapEnumValue($row[5] ?? null, $this->siteTypeLabelMap, SiteTypeEnum::all());
        $status = $this->mapEnumValue($row[6] ?? null, $this->siteStatusLabelMap, SiteStatusEnum::all());
        $addressEn = $this->trim($row[7]);
        $addressAr = $this->trim($row[8]);
        $city = $this->trim($row[9]);
        $country = $this->trim($row[10]);
        $latitude = $this->toFloat($row[11]);
        $longitude = $this->toFloat($row[12]);
        $siteManagerId = $this->toInt($row[13]);
        $contractType = $this->mapEnumValue($row[14] ?? null, $this->contractTypeLabelMap, ContractTypeEnum::all());
        $workingHoursType = $this->mapEnumValue($row[15] ?? null, $this->workingHoursTypeLabelMap, WorkingHoursTypeEnum::all());
        $workingHoursStart = $this->normalizeTime($row[16] ?? '');
        $workingHoursEnd = $this->normalizeTime($row[17] ?? '');

        $data = [
            'site_code' => $siteCode !== '' ? substr($siteCode, 0, 10) : null,
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr,
            ],
            'site_type' => $siteType,
            'status' => $status,
            'city' => $city !== '' ? $city : null,
            'country' => $country !== '' ? $country : null,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'site_manager_id' => $siteManagerId,
            'contract_type' => $contractType,
            'working_hours_type' => $workingHoursType,
            'working_hours_start' => $workingHoursStart,
            'working_hours_end' => $workingHoursEnd,
        ];

        if ($clientEn !== '' || $clientAr !== '') {
            $data['client_name'] = [
                'en' => $clientEn,
                'ar' => $clientAr,
            ];
        }

        if ($addressEn !== '' || $addressAr !== '') {
            $data['address'] = [
                'en' => $addressEn,
                'ar' => $addressAr,
            ];
        }

        return array_filter(
            $data,
            fn ($v) => $v !== null && $v !== '' && $v !== []
        );
    }

    private function normalizeTime(string $s): ?string
    {
        $s = trim($s);
        if ($s === '') {
            return null;
        }
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $s, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }

        return null;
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

    private function toFloat(mixed $v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }

        return null;
    }

    /**
     * @param  array<int, string>  $labels
     * @return array<string, int>
     */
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

    /**
     * @return array<string, mixed>
     */
    private function validationRules(int $companyId): array
    {
        return [
            'company_id' => ['required', 'integer', ActiveExists::live('companies')],
            'site_code' => ['nullable', 'string', 'max:10'],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'client_name' => ['nullable', 'array'],
            'client_name.en' => ['nullable', 'string', 'max:255'],
            'client_name.ar' => ['nullable', 'string', 'max:255'],
            'site_type' => ['nullable', 'integer', Rule::in(SiteTypeEnum::all())],
            'status' => ['nullable', 'integer', Rule::in(SiteStatusEnum::all())],
            'address' => ['nullable', 'array'],
            'address.en' => ['nullable', 'string'],
            'address.ar' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'site_manager_id' => ['nullable', 'integer', ActiveExists::siteManager($companyId)],
            'contract_type' => ['nullable', 'integer', Rule::in(ContractTypeEnum::all())],
            'working_hours_type' => ['nullable', 'integer', Rule::in(WorkingHoursTypeEnum::all())],
            'working_hours_start' => ['nullable', 'date_format:H:i'],
            'working_hours_end' => ['nullable', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<int, string>
     */
    private function siteTypeLabels(): array
    {
        return [
            SiteTypeEnum::MALL => 'Mall',
            SiteTypeEnum::HOSPITAL => 'Hospital',
            SiteTypeEnum::RESIDENTIAL => 'Residential',
            SiteTypeEnum::COMMERCIAL => 'Commercial',
            SiteTypeEnum::INDUSTRIAL => 'Industrial',
            SiteTypeEnum::EDUCATIONAL => 'Educational',
            SiteTypeEnum::OFFICE => 'Office',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function siteStatusLabels(): array
    {
        return [
            SiteStatusEnum::ACTIVE => 'Active',
            SiteStatusEnum::INACTIVE => 'Inactive',
            SiteStatusEnum::UNDER_MAINTENANCE => 'Under maintenance',
            SiteStatusEnum::PENDING_ONBOARDING => 'Pending Onboarding',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function contractTypeLabels(): array
    {
        return [
            ContractTypeEnum::STANDARD_SUPPORT => 'Standard support',
            ContractTypeEnum::PREMIUM_SUPPORT => 'Premium support',
            ContractTypeEnum::BASIC_SUPPORT => 'Basic support',
            ContractTypeEnum::CUSTOM => 'Custom',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function workingHoursTypeLabels(): array
    {
        return [
            WorkingHoursTypeEnum::HOURS_24 => '24 hours',
            WorkingHoursTypeEnum::SHIFT_BASED => 'Shift based',
        ];
    }
}
