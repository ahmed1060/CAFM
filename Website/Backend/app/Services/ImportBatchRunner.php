<?php

namespace App\Services;

use App\Enums\ImportBatchType;
use App\Imports\AssetTemplateImport;
use App\Imports\BuildingTemplateImport;
use App\Imports\ChecklistTemplateImport;
use App\Imports\FloorTemplateImport;
use App\Imports\IncidentTemplateImport;
use App\Imports\MaintenanceTaskTemplateImport;
use App\Imports\PpmPlanTemplateImport;
use App\Imports\SiteTemplateImport;
use App\Imports\UnitTemplateImport;
use App\Imports\WorkPermitTaskTemplateImport;
use App\Imports\WorkPermitTemplateImport;
use InvalidArgumentException;

class ImportBatchRunner
{
    /**
     * @return array{created: array, errors: array}
     */
    public function run(string $type, string $absolutePath, array $options): array
    {
        return $this->runChunk($type, $absolutePath, $options, null, null);
    }

    /**
     * Process a row range from the spreadsheet. When start/end are null, the full sheet is processed.
     *
     * @return array{created: array, errors: array}
     */
    public function runChunk(
        string $type,
        string $absolutePath,
        array $options,
        ?int $startRow,
        ?int $endRow,
    ): array {
        return match ($type) {
            ImportBatchType::ASSETS => app(AssetTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::SITES => app(SiteTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::PPM_PLANS => app(PpmPlanTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::INCIDENTS => app(IncidentTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::CHECKLISTS => app(ChecklistTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::MAINTENANCE_TASKS => app(MaintenanceTaskTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::WORK_PERMITS => app(WorkPermitTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::WORK_PERMIT_TASKS => app(WorkPermitTaskTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::BUILDINGS => app(BuildingTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::FLOORS => app(FloorTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            ImportBatchType::UNITS => app(UnitTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            default => throw new InvalidArgumentException('Unknown import batch type: ' . $type),
        };
    }
}
