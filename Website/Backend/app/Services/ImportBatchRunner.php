<?php

namespace App\Services;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Imports\AssetTemplateImport;
use App\Imports\BuildingTemplateImport;
use App\Imports\ChecklistTemplateImport;
use App\Imports\FloorTemplateImport;
use App\Imports\IncidentTemplateImport;
use App\Imports\MaintenanceTaskTemplateImport;
use App\Imports\PpmPlanTemplateImport;
use App\Imports\SiteTemplateImport;
use App\Imports\SparePartTemplateImport;
use App\Imports\UnitTemplateImport;
use App\Imports\WorkPermitTaskTemplateImport;
use App\Imports\WorkPermitTemplateImport;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ImportBatchRunner
{
    /**
     * @return array{created: array, errors: array}
     */
    public function runBatchChunk(ImportBatch $batch, string $absolutePath, int $startRow, int $endRow): array
    {
        $options = $batch->options ?? [];
        $actor = User::query()->findOrFail($batch->user_id);
        $options['allowed_site_ids'] = $actor->getAllowedSiteIds();
        $options['actor_id'] = (int) $actor->id;
        if ($batch->exists) {
            // BE-14: each row is recorded under its batch (ImportRowLedger).
            $options['import_batch_id'] = (int) $batch->id;
            $options['import_type'] = $batch->type;
        }

        $permission = match ($batch->type) {
            ImportBatchType::BUILDINGS, ImportBatchType::FLOORS, ImportBatchType::UNITS => PermissionEnum::SITES_EDIT,
            ImportBatchType::CHECKLISTS, ImportBatchType::MAINTENANCE_TASKS => PermissionEnum::PPM_CREATE_PLAN,
            ImportBatchType::SPARE_PARTS => PermissionEnum::SPARE_PARTS_MANAGE,
            default => null,
        };
        if ($permission !== null) {
            Gate::forUser($actor)->authorize($permission);
        }
        if ($batch->type === ImportBatchType::MAINTENANCE_TASKS) {
            $options['allow_task_group_creation'] = $actor->can(PermissionEnum::SETTINGS_MANAGE_TASK_GROUPS);
        }

        if (! $actor->isSuperAdmin() && ! isset($options['site_id']) && in_array($batch->type, [
            ImportBatchType::ASSETS,
            ImportBatchType::BUILDINGS,
            ImportBatchType::FLOORS,
            ImportBatchType::UNITS,
            ImportBatchType::PPM_PLANS,
            ImportBatchType::INCIDENTS,
            ImportBatchType::CHECKLISTS,
            ImportBatchType::WORK_PERMITS,
            ImportBatchType::SPARE_PARTS,
        ], true)) {
            throw new AuthorizationException('The import must specify an accessible site.');
        }

        if (isset($options['site_id'])) {
            Gate::forUser($actor)->authorize('access-site', (int) $options['site_id']);
        }
        if (isset($options['company_id']) && ! $actor->isSuperAdmin()
            && ($actor->company_id ?? $actor->resolveCompanyIdFromContext()) !== (int) $options['company_id']) {
            throw new AuthorizationException('The import must specify your company.');
        }

        return $this->runChunk($batch->type, $absolutePath, $options, $startRow, $endRow);
    }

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
            ImportBatchType::SPARE_PARTS => app(SparePartTemplateImport::class)->import($absolutePath, $options, $startRow, $endRow),
            default => throw new InvalidArgumentException('Unknown import batch type: ' . $type),
        };
    }
}
