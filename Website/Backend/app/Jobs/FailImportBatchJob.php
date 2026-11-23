<?php

namespace App\Jobs;

use App\Enums\ImportBatchStatus;
use App\Models\ImportBatch;
use App\Services\ImportBatchCompletionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FailImportBatchJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public int $importBatchId,
        public string $message,
    ) {
    }

    public function handle(ImportBatchCompletionService $completionService): void
    {
        $batch = ImportBatch::query()->find($this->importBatchId);

        if (! $batch) {
            return;
        }

        if ($batch->status !== ImportBatchStatus::PROCESSING && $batch->status !== ImportBatchStatus::PENDING) {
            return;
        }

        // Keep a more specific chunk error if ProcessImportChunkJob::failed already stored one.
        if (filled($batch->error_message) && str_starts_with((string) $batch->error_message, 'Chunk ')) {
            $completionService->fail($batch, $batch->error_message);

            return;
        }

        $completionService->fail($batch, $this->message);
    }
}
