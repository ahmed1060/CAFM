<?php

namespace App\Jobs;

use App\Enums\ImportBatchStatus;
use App\Models\ImportBatch;
use App\Services\ImportBatchChunkResultStorage;
use App\Services\ImportBatchCompletionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class FinalizeImportBatchJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public int $importBatchId,
    ) {
    }

    public function handle(
        ImportBatchChunkResultStorage $chunkResultStorage,
        ImportBatchCompletionService $completionService,
    ): void {
        $batch = ImportBatch::query()->find($this->importBatchId);

        if (! $batch || $batch->status !== ImportBatchStatus::PROCESSING) {
            return;
        }

        $merged = $chunkResultStorage->mergeAll($batch->id);
        $completionService->complete($batch, $merged);
    }
}
