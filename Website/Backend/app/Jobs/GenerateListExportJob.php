<?php

namespace App\Jobs;

use App\Enums\ExportBatchStatus;
use App\Models\ExportBatch;
use App\Models\User;
use App\Support\LongJobQueue;
use App\Support\PublicErrorMessage;
use App\Support\QueuedListExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * P1-39 (PERF-09, BE-16): builds an assets, incidents, sites, companies or work permits export
 * on the exports queue, with the filters and the user that asked for it.
 */
class GenerateListExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(public int $exportBatchId)
    {
        $this->onConnection(LongJobQueue::connection())->onQueue(LongJobQueue::queue());
    }

    public function handle(): void
    {
        $batch = ExportBatch::query()->find($this->exportBatchId);
        if (! $batch || $batch->status !== ExportBatchStatus::PENDING) {
            return;
        }

        $batch->update([
            'status' => ExportBatchStatus::PROCESSING,
            'started_at' => now(),
            'error_message' => null,
        ]);

        $previousRequest = app('request');

        try {
            $user = User::query()->findOrFail($batch->user_id);
            $query = is_array($batch->options['query'] ?? null) ? $batch->options['query'] : [];

            $request = Request::create('/', 'GET', $query);
            $request->setUserResolver(fn () => $user);
            app()->instance('request', $request);
            Auth::setUser($user);

            $writer = app(QueuedListExport::writerClass($batch->type));
            $result = $writer->writeExportFile($request);

            $batch->update([
                'status' => ExportBatchStatus::COMPLETED,
                'stored_path' => $result['path'],
                'download_filename' => $result['filename'],
                'rows_written' => $result['rows'],
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('list.export.failed', [
                'export_batch_id' => $this->exportBatchId,
                'type' => $batch->type,
                'message' => $e->getMessage(),
            ]);

            $batch->update([
                'status' => ExportBatchStatus::FAILED,
                'error_message' => PublicErrorMessage::for($e, 'Export failed.'),
                'finished_at' => now(),
            ]);
        } finally {
            app()->instance('request', $previousRequest);
        }
    }
}
