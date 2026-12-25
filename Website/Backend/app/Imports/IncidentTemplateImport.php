<?php

namespace App\Imports;

use App\Enums\ContributingFactorEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\IncidentTypeEnum;
use App\Imports\Concerns\ImportsRowRange;
use App\Services\IncidentService;
use App\Support\ActiveExists;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class IncidentTemplateImport
{
    use ImportsRowRange;

    /** Template columns: A=Title, B=Type, C=Classification, D=Severity, E=Status, F=Description, G=Specific Location, H=Injured, I=Witnesses, J=Immediate Actions, K=Contributing Factors, L=Additional Comments, M=Violation, N=Escalation Required, O=Occurred At */
    private const SHEET_NAME = 'Incidents';

    /** @var array<string, int> */
    private array $classificationLabelMap;

    /** @var array<string, int> */
    private array $severityLabelMap;

    /** @var array<string, int> */
    private array $statusLabelMap;

    public function __construct(
        private IncidentService $incidentService
    ) {
        $this->classificationLabelMap = $this->buildLabelMap(IncidentClassificationEnum::labels());
        $this->severityLabelMap = $this->buildLabelMap(IncidentSeverityEnum::labels());
        $this->statusLabelMap = $this->buildLabelMap(IncidentStatusEnum::labels());
    }

    /**
     * Import incidents from the uploaded template file.
     *
     * @param  string $filePath  Full path to the uploaded file
     * @param  array{site_id?: int, reported_by_id?: int} $options
     * @return array{created: array<int, array{id: int, incident_number: string, row: int}>, errors: array<int, array{row: int, message: string}>}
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

            $data = $this->mapRowToIncidentData($rowData);
            $data['site_id'] = $data['site_id'] ?? $options['site_id'] ?? null;
            $data['reported_by_id'] = $data['reported_by_id'] ?? $options['reported_by_id'] ?? null;

            $validator = Validator::make($data, $this->validationRules($data));
            if ($validator->fails()) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => implode(' ', $validator->errors()->all()),
                ];
                $rowNumber++;

                continue;
            }

            try {
                $incident = $this->incidentService->create($validator->validated(), notify: false);
                $created[] = [
                    'id' => $incident->id,
                    'incident_number' => $incident->incident_number,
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

    private function readRow(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $row): array
    {
        $values = [];
        for ($col = 'A'; $col <= 'O'; $col++) {
            $coord = $col . $row;
            // Column O = Occurred At: use formatted value so Excel date serial becomes readable date string
            if ($col === 'O') {
                $values[] = $this->getCellFormattedValue($sheet, $coord);
            } else {
                $values[] = $this->getCellValue($sheet, $coord);
            }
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

    /**
     * Get cell value as string (formatted), so dates show as date strings and text is consistent.
     */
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
        // Excel stores dates as serial numbers; convert to date string
        if (is_numeric($value)) {
            $floatVal = (float) $value;
            // Excel serial date range (roughly 1900-2200)
            if ($floatVal >= 1 && $floatVal <= 1000000) {
                try {
                    $dt = ExcelDate::excelToDateTimeObject($floatVal);

                    return $dt->format('Y-m-d H:i:s');
                } catch (\Throwable) {
                    // fall through to string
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

    private function mapRowToIncidentData(array $row): array
    {
        $title = $this->trim($row[0]);
        $type = $this->trim($row[1]);
        $classification = $this->mapEnumValue(
            $row[2],
            $this->classificationLabelMap,
            IncidentClassificationEnum::all()
        );
        $severity = $this->mapEnumValue(
            $row[3],
            $this->severityLabelMap,
            IncidentSeverityEnum::all()
        );
        $status = $this->mapEnumValue(
            $row[4],
            $this->statusLabelMap,
            IncidentStatusEnum::all()
        );
        $description = $this->trim($row[5]);
        $specificLocation = $this->trim($row[6]);
        $injured = $this->trim($row[7]);
        $witnesses = $this->trim($row[8]);
        $immediateActions = $this->trim($row[9]);
        $contributingFactors = $this->trim($row[10]);
        $additionalComments = $this->trim($row[11]);
        $violation = $this->toBool($row[12]);
        $escalationRequired = $this->toBool($row[13]);
        $occurredAt = $this->trim($row[14]);

        $data = [
            'title' => $title,
            'type' => $type,
            'classification' => $classification,
            'severity' => $severity,
            'status' => $status,
            'description' => $description ?: null,
            'specific_location' => $specificLocation ?: null,
            'injured_affected_persons' => $this->splitCommaSeparated($injured),
            'witnesses' => $this->splitCommaSeparated($witnesses),
            'immediate_actions_taken' => $immediateActions ?: null,
            'contributing_factors' => $this->parseContributingFactors($contributingFactors),
            'additional_comments' => $additionalComments ?: null,
            'violation' => $violation,
            'escalation_required' => $escalationRequired,
            'occurred_at' => $this->parseDate($occurredAt),
        ];

        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }

    private function trim(mixed $v): string
    {
        return is_scalar($v) ? trim((string) $v) : '';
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

    /**
     * Map either a numeric DB value or a human label to the enum integer.
     *
     * @param  array<string, int>  $labelMap
     * @param  array<int, int>  $allowedValues
     */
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

    private function toBool(mixed $v): ?bool
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_bool($v)) {
            return $v;
        }
        if (is_numeric($v)) {
            $n = (int) $v;
            if ($n === 1) {
                return true;
            }
            if ($n === 0) {
                return false;
            }

            return null;
        }

        $normalized = strtolower(trim((string) $v));
        if (in_array($normalized, ['1', 'y', 'yes', 'true'], true)) {
            return true;
        }
        if (in_array($normalized, ['0', 'n', 'no', 'false'], true)) {
            return false;
        }

        return null;
    }

    private function splitCommaSeparated(string $s): array
    {
        if ($s === '') {
            return [];
        }
        $parts = array_map('trim', explode(',', $s));

        return array_values(array_filter($parts, fn ($p) => $p !== ''));
    }

    private function parseContributingFactors(string $s): array
    {
        $candidates = $this->splitCommaSeparated($s);
        $allowed = ContributingFactorEnum::all();
        $normalize = fn (string $v) => preg_replace('/\s+/', ' ', trim($v));
        $allowedByNormalized = [];
        foreach ($allowed as $a) {
            $allowedByNormalized[$normalize($a)] = $a;
        }
        $result = [];
        foreach ($candidates as $c) {
            $key = $normalize($c);
            if ($key !== '' && isset($allowedByNormalized[$key])) {
                $result[] = $allowedByNormalized[$key];
            }
        }

        return $result;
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

        return date('Y-m-d H:i:s', $ts);
    }

    /** @param  array<string, mixed>  $data */
    private function validationRules(array $data): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:100', Rule::in(IncidentTypeEnum::all())],
            // CLS-05: the type carries it; only "Other" needs the column filled.
            'classification' => [
                Rule::requiredIf(IncidentTypeEnum::classificationOf($data['type'] ?? null) === null),
                'nullable',
                'integer',
                'in:' . implode(',', IncidentClassificationEnum::all()),
            ],
            'severity' => ['required', 'integer', 'in:' . implode(',', IncidentSeverityEnum::all())],
            'status' => ['nullable', 'integer', 'in:' . implode(',', IncidentStatusEnum::all())],
            'description' => ['nullable', 'string'],
            'specific_location' => ['nullable', 'string', 'max:500'],
            'injured_affected_persons' => ['nullable', 'array'],
            'injured_affected_persons.*' => ['string', 'max:255'],
            'witnesses' => ['nullable', 'array'],
            'witnesses.*' => ['string', 'max:255'],
            'immediate_actions_taken' => ['nullable', 'string'],
            'contributing_factors' => ['nullable', 'array'],
            'contributing_factors.*' => ['string', Rule::in(ContributingFactorEnum::all())],
            'additional_comments' => ['nullable', 'string'],
            'violation' => ['nullable', 'boolean'],
            'escalation_required' => ['nullable', 'boolean'],
            'occurred_at' => ['nullable', 'date'],
            'site_id' => ['required', 'integer', ActiveExists::live('sites')],
            'reported_by_id' => ['nullable', 'integer', ActiveExists::live('users')],
        ];
    }
}
