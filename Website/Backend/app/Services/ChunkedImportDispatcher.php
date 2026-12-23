<?php

namespace App\Services;

use App\Enums\ImportBatchStatus;
use App\Events\ImportBatchStatusUpdated;
use App\Imports\Support\ImportChunkPlanner;
use App\Jobs\FailImportBatchJob;
use App\Jobs\FinalizeImportBatchJob;
use App\Jobs\ProcessImportChunkJob;
use App\Models\ImportBatch;
use App\Support\LongJobQueue;
use App\Support\PublicErrorMessage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ChunkedImportDispatcher
{
    public function __construct(
        private ImportChunkPlanner $chunkPlanner,
        private ImportBatchCompletionService $completionService,
        private ImportBatchRunner $importBatchRunner,
        private ImportBatchChunkResultStorage $chunkResultStorage,
    ) {
    }

    public function dispatch(ImportBatch $batch): void
    {
        $disk = Storage::disk(config('filesystems.imports_pending_disk', 'local'));
        $storedPath = $batch->stored_path;

        if (! $storedPath || ! $disk->exists($storedPath)) {
            throw new RuntimeException(
                'Import file is missing or was already processed. If the server uses a queue worker, ensure it runs as the same user as PHP-FPM, or set IMPORT_QUEUE_SYNC=true in .env.'
            );
        }

        $absolutePath = $disk->path($storedPath);
        $chunks = $this->chunkPlanner->planChunks($absolutePath, $batch->type, (array) ($batch->options ?? []));

        $batch->update([
            'status' => ImportBatchStatus::PROCESSING,
            'started_at' => now(),
            'total_chunks' => count($chunks),
            'processed_chunks' => 0,
        ]);

        ImportBatchStatusUpdated::broadcastSafely($batch->fresh());

        if ($chunks === []) {
            $this->completionService->complete($batch->fresh(), ['created' => [], 'errors' => []]);

            return;
        }

        if (config('queue.import_sync', false)) {
            $this->runSynchronously($batch, $chunks);

            return;
        }

        $jobs = [];

        foreach ($chunks as $index => $range) {
            $jobs[] = new ProcessImportChunkJob(
                importBatchId: $batch->id,
                chunkIndex: $index,
                startRow: $range['start'],
                endRow: $range['end'],
            );
        }

        $importBatchId = $batch->id;

        // P1-37: a batch pushes its jobs on the batch's own connection and queue, not each job's.
        $laravelBatch = Bus::batch($jobs)
            ->name('import-batch-' . $batch->uuid)
            ->onConnection(LongJobQueue::connection())
            ->onQueue(LongJobQueue::queue())
            ->then(function () use ($importBatchId) {
                FinalizeImportBatchJob::dispatch($importBatchId);
            })
            ->catch(function ($busBatch, ?\Throwable $e = null) use ($importBatchId) {
                $message = 'One or more import chunks failed after retries.';
                FailImportBatchJob::dispatch(
                    $importBatchId,
                    $e ? PublicErrorMessage::for($e, $message) : $message
                );
            })
            ->dispatch();

        $batch->update(['queue_batch_id' => $laravelBatch->id]);

        Log::info('Import batch chunked dispatch', [
            'import_batch_id' => $batch->id,
            'uuid' => $batch->uuid,
            'queue_batch_id' => $laravelBatch->id,
            'chunk_count' => count($chunks),
        ]);
    }

    /**
     * @param  list<array{start: int, end: int}>  $chunks
     */
    private function runSynchronously(ImportBatch $batch, array $chunks): void
    {
        try {
            foreach ($chunks as $index => $range) {
                $result = $this->importBatchRunner->runBatchChunk(
                    $batch,
                    $this->absolutePathForBatch($batch),
                    $range['start'],
                    $range['end'],
                );

                $this->chunkResultStorage->store($batch->id, $index, $result);
            }

            $merged = $this->chunkResultStorage->mergeAll($batch->id);
            $this->completionService->complete($batch->fresh(), $merged);
        } catch (\Throwable $e) {
            $this->completionService->fail($batch->fresh(), PublicErrorMessage::for($e, 'Import failed.'));
        }
    }

    private function absolutePathForBatch(ImportBatch $batch): string
    {
        $disk = Storage::disk(config('filesystems.imports_pending_disk', 'local'));
        $storedPath = $batch->stored_path;

        if (! $storedPath) {
            throw new RuntimeException('Import file path is missing.');
        }

        return $disk->path($storedPath);
    }
}
