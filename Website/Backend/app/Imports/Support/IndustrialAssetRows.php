<?php

namespace App\Imports\Support;

use App\Enums\AssetCriticalityEnum;
use App\Enums\AssetDomainEnum;
use App\Enums\IndustrialLevelEnum;
use App\Enums\MeterReadingSourceEnum;
use App\Imports\AssetTemplateImport;
use App\Models\Asset;
use App\Models\ProductionLine;
use App\Services\AssetService;
use App\Services\Industrial\AssetMaintenanceState;
use App\Services\Industrial\IndustrialAssetGuard;
use App\Services\Industrial\RunningHoursSchedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * V7 / CAFM Industrial, S6 (docs/v7/S6-data-through-templates.md, decision Q1): asset template rows
 * with the industrial columns N-V, created under the same rules as the asset screens (S1 guard,
 * S2 manual-field guard).
 *
 * The import runs in chunks that may run in parallel, so the order of rows can't be relied on:
 * when a row's parent is in the same file but not in the system yet, the parent's own row is
 * created first; when that row is reached later, the asset already made from it is recognised
 * (same serial, site and English name) and skipped without an error.
 */
class IndustrialAssetRows
{
    /** Column indexes in the row read by AssetTemplateImport::readRow(). */
    private const DOMAIN = 13;
    private const LEVEL = 14;
    private const PARENT = 15;
    private const LINE = 16;
    private const AREA = 17;
    private const POSITION = 18;
    private const CRITICALITY = 19;
    private const COUNTER = 20;
    private const COUNTER_DATE = 21;
    private const ASSET_CODE = 22;

    private const MAX_DEPTH = 3;

    /** serial => sheet row, for the sheet being imported */
    private array $serialRows = [];

    private ?string $indexedSheet = null;

    /** Parents made before their own row: reported with their row (and skipped when that row comes). */
    private array $early = [];

    public function __construct(
        private AssetService $assetService,
        private IndustrialAssetGuard $guard,
        private AssetMaintenanceState $maintenanceState,
        private RunningHoursSchedule $runningHours,
    ) {
    }

    /** A row is handled here when any of N-W is filled. */
    public function isIndustrialRow(array $row): bool
    {
        for ($i = self::DOMAIN; $i <= self::ASSET_CODE; $i++) {
            if (trim((string) ($row[$i] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $rowData  the row as read by the importer
     * @param  array<string, mixed>  $data  the row's base fields (A-M) mapped by the importer
     * @param  array{site_id?: int}  $options
     * @return array{asset: Asset, created: bool, warnings: list<string>, early: list<array{asset: Asset, row: int, warnings: list<string>}>}
     */
    public function import(Worksheet $sheet, int $row, array $rowData, array $data, array $options, AssetTemplateImport $importer, int $depth = 0): array
    {
        $this->indexSheet($sheet);
        $serial = trim((string) ($data['serial_number'] ?? ''));
        $siteId = isset($data['site_id']) ? (int) $data['site_id'] : null;

        $rules = $importer->validationRules();
        $rules['serial_number'] = ['required', 'string', 'max:255']; // industrial rows are referred to by serial
        $validator = Validator::make($data, $rules, ['serial_number.required' => 'Industrial rows need a Serial Number.']);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $existing = Asset::query()->where('serial_number', $serial)->first();
        if ($existing) {
            return $this->sameRow($existing, $data)
                ? ['asset' => $existing, 'created' => false, 'warnings' => [], 'early' => $this->drainEarly($depth)]
                : throw ValidationException::withMessages(['serial_number' => "The serial number {$serial} is already used by another asset."]);
        }

        $data = $validator->validated();
        $data += $this->industrialFields($rowData, $siteId, $sheet, $options, $importer, $depth, $serial);

        $this->guard->prepare($data);
        $this->maintenanceState->guardManualFields($data);

        try {
            $asset = $this->assetService->create($data, false);
        } catch (UniqueConstraintViolationException) {
            // Another chunk made it at the same moment.
            $asset = Asset::query()->where('serial_number', $serial)->firstOrFail();

            return ['asset' => $asset, 'created' => false, 'warnings' => [], 'early' => $this->drainEarly($depth)];
        }

        return ['asset' => $asset, 'created' => true, 'warnings' => $this->counter($asset, $rowData), 'early' => $this->drainEarly($depth)];
    }

    /**
     * @return array<string, mixed>
     */
    private function industrialFields(array $rowData, ?int $siteId, Worksheet $sheet, array $options, AssetTemplateImport $importer, int $depth, string $serial): array
    {
        $errors = [];
        $domain = $this->enumValue($rowData[self::DOMAIN] ?? null, AssetDomainEnum::labels(), AssetDomainEnum::labelsAr());
        $level = $this->enumValue($rowData[self::LEVEL] ?? null, IndustrialLevelEnum::labels());
        $parentSerial = trim((string) ($rowData[self::PARENT] ?? ''));
        $lineCode = trim((string) ($rowData[self::LINE] ?? ''));
        $criticality = strtoupper(trim((string) ($rowData[self::CRITICALITY] ?? '')));
        $position = trim((string) ($rowData[self::POSITION] ?? ''));

        if ($domain === null && trim((string) ($rowData[self::DOMAIN] ?? '')) !== '') {
            $errors['asset_domain'] = 'Asset Domain must be Facility or Industrial.';
        }
        $domain ??= ($level !== null || $parentSerial !== '' || $lineCode !== '') ? AssetDomainEnum::INDUSTRIAL : AssetDomainEnum::FACILITY;
        if ($level === null && trim((string) ($rowData[self::LEVEL] ?? '')) !== '') {
            $errors['industrial_level'] = 'Level must be Machine, Unit or Component.';
        }
        if ($criticality !== '' && ! in_array($criticality, AssetCriticalityEnum::all(), true)) {
            $errors['criticality'] = 'Criticality must be A, B or C.';
        }
        if ($position !== '' && (! ctype_digit($position) || (int) $position < 1)) {
            $errors['line_position'] = 'Line Position must be a whole number from 1.';
        }

        $assetCode = trim((string) ($rowData[self::ASSET_CODE] ?? ''));
        if ($assetCode !== '' && $domain !== AssetDomainEnum::INDUSTRIAL) {
            $errors['asset_code'] = 'Asset ID is for Industrial assets only.';
        } elseif (mb_strlen($assetCode) > 100) {
            $errors['asset_code'] = 'Asset ID can be 100 characters at most.';
        }

        $fields = [
            'asset_code' => $assetCode !== '' ? $assetCode : null,
            'asset_domain' => $domain,
            'industrial_level' => $level,
            'line_area' => trim((string) ($rowData[self::AREA] ?? '')) ?: null,
            'line_position' => $position !== '' && ctype_digit($position) ? (int) $position : null,
            'criticality' => $criticality !== '' ? $criticality : null,
        ];

        if ($lineCode !== '') {
            $lineId = $siteId ? ProductionLine::query()->where('site_id', $siteId)->where('code', $lineCode)->value('id') : null;
            if (! $lineId) {
                $errors['production_line_id'] = "No production line with code {$lineCode} on the upload's site.";
            }
            $fields['production_line_id'] = $lineId;
        }

        if ($parentSerial !== '') {
            if ($parentSerial === $serial) {
                $errors['parent_id'] = 'An asset can\'t be its own parent.';
            } else {
                $parent = Asset::query()->where('serial_number', $parentSerial)->when($siteId, fn ($q) => $q->where('site_id', $siteId))->first()
                    ?? $this->createFromFile($parentSerial, $sheet, $options, $importer, $depth);
                if (! $parent) {
                    $errors['parent_id'] = "Parent {$parentSerial} is not in the system or in this file (or its own row has an error).";
                }
                $fields['parent_id'] = $parent?->id;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return array_filter($fields, fn ($v) => $v !== null);
    }

    /** Create a parent from its own row in this file, before its turn. */
    private function createFromFile(string $serial, Worksheet $sheet, array $options, AssetTemplateImport $importer, int $depth): ?Asset
    {
        $row = $this->serialRows[$serial] ?? null;
        if ($row === null || $depth >= self::MAX_DEPTH) {
            return null;
        }
        $rowData = $importer->readRow($sheet, $row);
        $data = $importer->mapRowToAssetData($rowData, $options['site_id'] ?? null);
        if (isset($options['site_id'])) {
            $data['site_id'] = $options['site_id'];
        }

        try {
            $result = $this->import($sheet, $row, $rowData, $data, $options, $importer, $depth + 1);
            if ($result['created']) {
                $this->early[] = ['asset' => $result['asset'], 'row' => $row, 'warnings' => $result['warnings']];
            }

            return $result['asset'];
        } catch (\Throwable) {
            return null; // its own row reports the error when it is reached
        }
    }

    /** The early-made parents, handed back once by the top-level row. */
    private function drainEarly(int $depth): array
    {
        if ($depth > 0) {
            return [];
        }
        $early = $this->early;
        $this->early = [];

        return $early;
    }

    /** @return list<string> */
    private function counter(Asset $asset, array $rowData): array
    {
        $value = trim((string) ($rowData[self::COUNTER] ?? ''));
        if ($value === '') {
            return [];
        }
        if (! is_numeric($value) || (float) $value < 0) {
            return ["Asset created; the counter reading \"{$value}\" is not a number and was not recorded."];
        }
        $date = trim((string) ($rowData[self::COUNTER_DATE] ?? ''));

        try {
            $this->runningHours->record($asset, (float) $value, null, [
                'read_at' => $date !== '' ? $date : null,
                'source' => MeterReadingSourceEnum::IMPORTED,
                'note' => 'Asset template',
            ]);
        } catch (ValidationException $e) {
            return ['Asset created; counter reading not recorded: '.implode(' ', $e->validator->errors()->all())];
        }

        return [];
    }

    private function sameRow(Asset $asset, array $data): bool
    {
        return (int) $asset->site_id === (int) ($data['site_id'] ?? 0)
            && $asset->getTranslation('name', 'en', false) === ($data['name']['en'] ?? null);
    }

    private function indexSheet(Worksheet $sheet): void
    {
        $key = spl_object_id($sheet).':'.$sheet->getTitle();
        if ($this->indexedSheet === $key) {
            return;
        }
        $this->serialRows = [];
        $highest = $sheet->getHighestDataRow();
        for ($r = 2; $r <= $highest; $r++) {
            $serial = trim((string) $sheet->getCell('A'.$r)->getValue());
            if ($serial !== '' && ! isset($this->serialRows[$serial])) {
                $this->serialRows[$serial] = $r;
            }
        }
        $this->indexedSheet = $key;
    }

    /** @param  array<int, string>  ...$labelSets  English labels, then any other language */
    private function enumValue(mixed $raw, array ...$labelSets): ?int
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw) && array_key_exists((int) $raw, $labelSets[0])) {
            return (int) $raw;
        }
        foreach ($labelSets as $labels) {
            foreach ($labels as $value => $label) {
                if (mb_strtolower($label) === mb_strtolower($raw)) {
                    return (int) $value;
                }
            }
        }

        return null;
    }
}
