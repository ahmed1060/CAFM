<?php

namespace App\Services;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportBatchType;
use App\Enums\SystemLogAction;
use App\Events\ImportBatchStatusUpdated;
use App\Imports\Support\SheetRows;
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
        private ImportRowLedger $rowLedger,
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
            'result' => $this->report($importResult),
            'finished_at' => now(),
        ]);

        $this->cleanup($batch);
        ImportBatchStatusUpdated::broadcastSafely($batch->fresh());

        $this->notifyIncidents($batch, $importResult);
    }

    /**
     * BE-14: the rows saved before the import stopped stay, so they are reported too. Uploading the
     * same file again goes on with the rest.
     */
    public function fail(ImportBatch $batch, string $message): void
    {
        Log::warning('Import batch failed', [
            'import_batch_id' => $batch->id,
            'uuid' => $batch->uuid,
            'message' => $message,
        ]);

        $saved = $this->savedSoFar($batch);
        if ($saved['created'] !== []) {
            $this->recordSystemLogsIfNeeded($batch, $saved);
        }

        $batch->update([
            'status' => ImportBatchStatus::FAILED,
            'error_message' => $message,
            'result' => $saved['created'] === [] && $saved['errors'] === [] ? null : $this->report($saved),
            'finished_at' => now(),
        ]);

        $this->cleanup($batch);
        ImportBatchStatusUpdated::broadcastSafely($batch->fresh());
        $this->notifyIncidents($batch, $saved);
    }

    /**
     * @param  array{created: array, errors: array}  $importResult
     * @return array<string, mixed>
     */
    private function report(array $importResult): array
    {
        $notes = fn (string $kind): array => array_filter($importResult['errors'], fn ($e) => ($e['kind'] ?? null) === $kind);

        return [
            'created_count' => count($importResult['created']),
            // Notes about rows that updated a record (kind "merged", parts file) or were already
            // imported earlier are not errors.
            'error_count' => count($importResult['errors']) - count($notes('merged')) - count($notes('already_imported')),
            'already_imported_count' => array_sum(array_column($notes('already_imported'), 'count')),
            'created' => $importResult['created'],
            'errors' => $importResult['errors'],
        ];
    }

    /**
     * The finished chunks' reports, and the rows a chunk saved before it stopped.
     *
     * @return array{created: array, errors: array}
     */
    private function savedSoFar(ImportBatch $batch): array
    {
        $saved = $this->chunkResultStorage->mergeAll($batch->id);
        $rows = array_flip(array_column($saved['created'], 'row'));
        foreach ($this->rowLedger->createdBy($batch->id) as $line) {
            if (! isset($rows[$line['row'] ?? null])) {
                $saved['created'][] = $line;
            }
        }

        return $saved;
    }

    /**
     * P1-35 (FRM-22): one notification per site for the whole incident import.
     *
     * @param  array{created: array, errors: array}  $importResult
     */
    private function notifyIncidents(ImportBatch $batch, array $importResult): void
    {
        if ($batch->type !== ImportBatchType::INCIDENTS || $importResult['created'] === []) {
            return;
        }

        $incidentIds = array_values(array_filter(array_map(
            fn ($row) => isset($row['id']) ? (int) $row['id'] : null,
            $importResult['created'],
        )));
        $importedBy = $batch->user_id ?? $batch->options['reported_by_id'] ?? null;
        app(IncidentService::class)->notifyImported($incidentIds, $importedBy !== null ? (int) $importedBy : null);
    }

    public function cleanup(ImportBatch $batch): void
    {
        $disk = Storage::disk(config('filesystems.imports_pending_disk', 'local'));
        $storedPath = $batch->stored_path;

        if ($storedPath && $disk->exists($storedPath)) {
            SheetRows::forget($disk->path($storedPath));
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
