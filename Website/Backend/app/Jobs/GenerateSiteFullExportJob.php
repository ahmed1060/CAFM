<?php

namespace App\Jobs;

use App\Enums\ExportBatchStatus;
use App\Exports\SiteScopedFullDataExport;
use App\Models\ExportBatch;
use App\Models\User;
use App\Support\LongJobQueue;
use App\Support\PublicErrorMessage;
use App\Support\SiteExportScope;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateSiteFullExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public int $exportBatchId)
    {
        // P1-37 (PERF-12): long jobs run on the exports queue (Horizon's supervisor-exports).
        $this->onConnection(LongJobQueue::connection())->onQueue(LongJobQueue::queue());
    }

    public function handle(SiteScopedFullDataExport $exporter): void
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

        try {
            if (function_exists('ini_set')) {
                @ini_set('memory_limit', '1024M');
                @ini_set('max_execution_time', '3600');
            }

            $user = User::query()->findOrFail($batch->user_id);
            $options = is_array($batch->options) ? $batch->options : [];
            $requestSiteId = isset($options['site_id']) ? (int) $options['site_id'] : null;
            $siteIds = SiteExportScope::resolveSiteIds($user, $requestSiteId);

            if ($siteIds === []) {
                throw new \InvalidArgumentException('No sites available for export.');
            }

            $result = $exporter->build($siteIds, null, function (
                string $sheetName,
                int $sheetIndex,
                int $sheetTotal,
                int $rowsSoFar
            ) use ($batch): void {
                $options = is_array($batch->options) ? $batch->options : [];
                $options['progress'] = [
                    'current_sheet' => $sheetName,
                    'sheet_index' => $sheetIndex,
                    'sheet_total' => $sheetTotal,
                    'percent' => min(99, (int) floor((($sheetIndex - 1) / max(1, $sheetTotal)) * 100)),
                ];

                $batch->forceFill([
                    'options' => $options,
                    'rows_written' => $rowsSoFar,
                ])->save();
            });

            $batch->update([
                'status' => ExportBatchStatus::COMPLETED,
                'stored_path' => $result['path'],
                'download_filename' => 'site_full_export_' . now()->format('Y-m-d_His') . '.xlsx',
                'rows_written' => $result['rows'],
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::error('site_full.export.failed', [
                'export_batch_id' => $this->exportBatchId,
                'message' => $e->getMessage(),
            ]);

            $batch->update([
                'status' => ExportBatchStatus::FAILED,
                'error_message' => PublicErrorMessage::for($e, 'Export failed.'),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        $batch = ExportBatch::query()->find($this->exportBatchId);
        if (! $batch || $batch->status === ExportBatchStatus::COMPLETED) {
            return;
        }

        $batch->update([
            'status' => ExportBatchStatus::FAILED,
            'error_message' => $e ? PublicErrorMessage::for($e, 'Export job failed.') : 'Export job failed.',
            'finished_at' => now(),
        ]);
    }
}
