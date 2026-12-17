<?php

namespace App\Jobs;

use App\Enums\ImportBatchStatus;
use App\Events\ImportBatchStatusUpdated;
use App\Models\ImportBatch;
use App\Services\ChunkedImportDispatcher;
use App\Services\ImportBatchCompletionService;
use App\Support\LongJobQueue;
use App\Support\PublicErrorMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessImportBatchJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout;

    public int $tries = 1;

    public function __construct(
        public int $importBatchId,
        public ?string $storedPath = null,
    ) {
        // Planning + pushing many chunk jobs to Redis can exceed the old 120s limit on large files.
        $this->timeout = max(120, (int) config('imports.batch_dispatch_timeout', 600));

        // P1-37 (PERF-12): imports run on the exports queue, away from notifications.
        $this->onConnection(LongJobQueue::connection())->onQueue(LongJobQueue::queue());
    }

    public function handle(
        ChunkedImportDispatcher $chunkedImportDispatcher,
        ImportBatchCompletionService $completionService,
    ): void {
        // Large XLSX planning/chunking can exceed the default 128M CLI/FPM limit.
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', (string) config('imports.memory_limit', '512M'));
        }

        $batch = ImportBatch::query()->find($this->importBatchId);

        if (! $batch || $batch->status !== ImportBatchStatus::PENDING) {
            return;
        }

        if ($this->storedPath !== null && $batch->stored_path !== $this->storedPath) {
            $batch->update(['stored_path' => $this->storedPath]);
            $batch->refresh();
        }

        try {
            $chunkedImportDispatcher->dispatch($batch);
        } catch (Throwable $e) {
            $completionService->fail($batch->fresh(), PublicErrorMessage::for($e, 'Import failed.'));
        }
    }

    public function failed(?Throwable $exception): void
    {
        $batch = ImportBatch::query()->find($this->importBatchId);

        if (! $batch) {
            return;
        }

        if ($batch->status === ImportBatchStatus::PROCESSING || $batch->status === ImportBatchStatus::PENDING) {
            app(ImportBatchCompletionService::class)->fail(
                $batch,
                $exception ? PublicErrorMessage::for($exception, 'Import job failed.') : 'Import job failed.'
            );

            return;
        }

        ImportBatchStatusUpdated::broadcastSafely($batch->fresh());
    }
}
