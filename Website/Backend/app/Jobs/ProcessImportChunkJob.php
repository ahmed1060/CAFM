<?php

namespace App\Jobs;

use App\Enums\ImportBatchType;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\ImportBatchChunkResultStorage;
use App\Services\ImportBatchRunner;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessImportChunkJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout;

    public int $tries = 3;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public int $importBatchId,
        public int $chunkIndex,
        public int $startRow,
        public int $endRow,
    ) {
        $this->timeout = max(60, (int) config('imports.chunk_timeout', 600));
    }

    public function handle(ImportBatchRunner $runner, ImportBatchChunkResultStorage $chunkResultStorage): void
    {
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', (string) config('imports.memory_limit', '512M'));
        }

        if ($this->batch()?->cancelled()) {
            return;
        }

        $batch = ImportBatch::query()->find($this->importBatchId);

        if (! $batch || ! $batch->stored_path) {
            throw new RuntimeException('Import batch is missing or file was already cleaned up.');
        }

        $disk = Storage::disk(config('filesystems.imports_pending_disk', 'local'));

        if (! $disk->exists($batch->stored_path)) {
            throw new RuntimeException('Import file is missing for chunk processing.');
        }

        $absolutePath = $disk->path($batch->stored_path);

        $options = $batch->options ?? [];
        $actor = User::query()->findOrFail($batch->user_id);
        $options['allowed_site_ids'] = $actor->getAllowedSiteIds();

        if (! $actor->isSuperAdmin() && ! isset($options['site_id']) && in_array($batch->type, [
            ImportBatchType::ASSETS,
            ImportBatchType::BUILDINGS,
            ImportBatchType::FLOORS,
            ImportBatchType::UNITS,
            ImportBatchType::PPM_PLANS,
            ImportBatchType::INCIDENTS,
            ImportBatchType::CHECKLISTS,
            ImportBatchType::WORK_PERMITS,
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

        $result = $runner->runChunk(
            $batch->type,
            $absolutePath,
            $options,
            $this->startRow,
            $this->endRow,
        );

        $chunkResultStorage->store($this->importBatchId, $this->chunkIndex, $result);

        $batch->increment('processed_chunks');
    }

    public function failed(?Throwable $e): void
    {
        $message = $e?->getMessage() ?? 'Import chunk job failed.';

        Log::error('Import chunk job failed', [
            'import_batch_id' => $this->importBatchId,
            'chunk_index' => $this->chunkIndex,
            'start_row' => $this->startRow,
            'end_row' => $this->endRow,
            'exception' => $message,
        ]);

        // Persist the real failure reason so status polling shows more than the generic batch message.
        $batch = ImportBatch::query()->find($this->importBatchId);
        if ($batch && blank($batch->error_message)) {
            $batch->update([
                'error_message' => sprintf(
                    'Chunk %d (rows %d-%d) failed: %s',
                    $this->chunkIndex,
                    $this->startRow,
                    $this->endRow,
                    $message
                ),
            ]);
        }
    }
}
