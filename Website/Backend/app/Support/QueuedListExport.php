<?php

namespace App\Support;

use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Http\Controllers\Dashboard\Assets\AssetController;
use App\Http\Controllers\Dashboard\Companies\CompanyController;
use App\Http\Controllers\Dashboard\Incidents\IncidentController;
use App\Http\Controllers\Dashboard\Sites\SiteController;
use App\Http\Controllers\Dashboard\WorkPermits\WorkPermitController;
use App\Jobs\GenerateListExportJob;
use App\Models\ExportBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * P1-39 (PERF-09, BE-16): list exports with ?async=1 build on the exports queue.
 * The job replays the same filters, as the same user, through the controller's writeExportFile().
 */
final class QueuedListExport
{
    /** @var array<string, class-string<WritesListExport>> */
    private const WRITERS = [
        ExportBatchType::ASSETS => AssetController::class,
        ExportBatchType::INCIDENTS => IncidentController::class,
        ExportBatchType::SITES => SiteController::class,
        ExportBatchType::COMPANIES => CompanyController::class,
        ExportBatchType::WORK_PERMITS => WorkPermitController::class,
    ];

    /** Query keys that only steer the export itself, never the rows. */
    private const NON_FILTER_KEYS = ['async', 'queue', 'page', 'per_page'];

    public static function wanted(Request $request): bool
    {
        return $request->boolean('async') || $request->boolean('queue');
    }

    public static function queue(Request $request, string $type): JsonResponse
    {
        self::writerClass($type);

        $batch = ExportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $request->user()->id,
            'type' => $type,
            'status' => ExportBatchStatus::PENDING,
            'options' => ['query' => self::filters($request)],
        ]);

        GenerateListExportJob::dispatch($batch->id);

        return response()->json([
            'message' => 'Export queued. Poll status, then download when completed.',
            'export_batch' => [
                'uuid' => $batch->uuid,
                'status' => $batch->status,
                'status_url' => url('/api/v1/exports/' . $batch->uuid),
                'download_url' => url('/api/v1/exports/' . $batch->uuid . '/download'),
            ],
        ], 202);
    }

    /**
     * @return class-string<WritesListExport>
     */
    public static function writerClass(string $type): string
    {
        if (! isset(self::WRITERS[$type])) {
            throw new InvalidArgumentException('Unknown list export type: ' . $type);
        }

        return self::WRITERS[$type];
    }

    /**
     * @return array<string, mixed>
     */
    private static function filters(Request $request): array
    {
        return collect($request->query())->except(self::NON_FILTER_KEYS)->all();
    }
}
