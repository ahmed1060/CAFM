<?php

namespace App\Services;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportBatchType;
use App\Enums\SystemLogAction;
use App\Events\ImportBatchStatusUpdated;
use App\Models\Company;
use App\Models\ImportBatch;
use App\Models\Site;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportBatchCompletionService
{
    public function __construct(
        private SystemLogService $systemLogService,
        private ImportBatchChunkResultStorage $chunkResultStorage,
    ) {
    }

    /**
     * @param  array{created: array, errors: array}  $importResult
     */
    public function complete(ImportBatch $batch, array $importResult): void
    {
        $this->recordSystemLogsIfNeeded($batch, $importResult);

        $batch->update([
            'status' => ImportBatchStatus::COMPLETED,
            'result' => [
                'created_count' => count($importResult['created']),
                // A note about rows that updated an existing record (kind "merged", parts file) is not an error.
                'error_count' => count(array_filter($importResult['errors'], fn ($e) => ($e['kind'] ?? null) !== 'merged')),
                'created' => $importResult['created'],
                'errors' => $importResult['errors'],
            ],
            'finished_at' => now(),
        ]);

        $this->cleanup($batch);
        ImportBatchStatusUpdated::broadcastSafely($batch->fresh());

        // P1-35 (FRM-22): one notification per site for the whole incident import.
        if ($batch->type === ImportBatchType::INCIDENTS) {
            $incidentIds = array_values(array_filter(array_map(
                fn ($row) => isset($row['id']) ? (int) $row['id'] : null,
                $importResult['created'],
            )));
            $importedBy = $batch->user_id ?? $batch->options['reported_by_id'] ?? null;
            app(IncidentService::class)->notifyImported($incidentIds, $importedBy !== null ? (int) $importedBy : null);
        }
    }

    public function fail(ImportBatch $batch, string $message): void
    {
        Log::warning('Import batch failed', [
            'import_batch_id' => $batch->id,
            'uuid' => $batch->uuid,
            'message' => $message,
        ]);

        $batch->update([
            'status' => ImportBatchStatus::FAILED,
            'error_message' => $message,
            'finished_at' => now(),
        ]);

        $this->cleanup($batch);
        ImportBatchStatusUpdated::broadcastSafely($batch->fresh());
    }

    public function cleanup(ImportBatch $batch): void
    {
        $disk = Storage::disk(config('filesystems.imports_pending_disk', 'local'));
        $storedPath = $batch->stored_path;

        if ($storedPath && $disk->exists($storedPath)) {
            $disk->delete($storedPath);
        }

        $this->chunkResultStorage->deleteAll($batch->id);

        if ($batch->stored_path !== null) {
            $batch->update(['stored_path' => null]);
        }
    }

    /**
     * @param  array{created: array, errors: array}  $importResult
     */
    private function recordSystemLogsIfNeeded(ImportBatch $batch, array $importResult): void
    {
        $createdCount = count($importResult['created']);
        $errorCount = count($importResult['errors']);
        $options = $batch->options ?? [];

        if ($batch->type === ImportBatchType::ASSETS) {
            $siteId = isset($options['site_id']) ? (int) $options['site_id'] : null;
            $meta = [
                'created_count' => $createdCount,
                'error_count' => $errorCount,
            ];
            if ($siteId !== null) {
                $site = Site::query()->find($siteId);
                if ($site) {
                    $this->systemLogService->recordForSubject(
                        SystemLogAction::ASSET_IMPORT_BATCH,
                        $site,
                        null,
                        null,
                        $meta
                    );
                }
            } else {
                $this->systemLogService->record(
                    SystemLogAction::ASSET_IMPORT_BATCH,
                    null,
                    null,
                    null,
                    null,
                    $meta
                );
            }

            return;
        }

        if ($batch->type === ImportBatchType::SITES) {
            $companyId = isset($options['company_id']) ? (int) $options['company_id'] : null;
            if ($companyId === null) {
                return;
            }
            $company = Company::query()->find($companyId);
            if (! $company) {
                return;
            }
            $this->systemLogService->record(
                SystemLogAction::SITE_IMPORT_BATCH,
                Company::class,
                $companyId,
                null,
                null,
                [
                    'created_count' => $createdCount,
                    'error_count' => $errorCount,
                ],
                null,
                null,
                null,
                $companyId
            );
        }
    }
}
