<?php

namespace App\Http\Controllers\Dashboard\Incidents;

use App\Enums\ContributingFactorEnum;
use App\Enums\ImportBatchType;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\PermissionEnum;
use App\Exports\IncidentDataExport;
use App\Exports\IncidentTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Incidents\ImportIncidentsRequest;
use App\Http\Requests\Dashboard\Incidents\StoreIncidentRequest;
use App\Http\Requests\Dashboard\Incidents\UpdateIncidentRequest;
use App\Http\Requests\Mobile\Incidents\StoreMobileIncidentRequest;
use App\Http\Resources\Dashboard\IncidentResource;
use App\Models\Incident;
use App\Services\IncidentService;
use App\Services\MediaService;
use App\Services\QueuedImportService;
use App\Support\Uploads\UploadKind;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IncidentController extends Controller
{
    use HandlesSiteScoping;

    /**
     * Incident controller constructor.
     *
     * @param  \App\Services\IncidentService $incidentService
     * @param  \App\Exports\IncidentTemplateExport $incidentTemplateExport
     */
    public function __construct(
        private IncidentService $incidentService,
        private IncidentTemplateExport $incidentTemplateExport,
        private IncidentDataExport $incidentDataExport,
        private QueuedImportService $queuedImportService
    ) {
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_VIEW_LIST)->only(['index', 'contributingFactors', 'stats', 'export']);
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_CREATE)->only(['store', 'storeMobile']);
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_DELETE)->only(['destroy']);
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_IMPORT_BULK)->only(['downloadTemplate', 'import']);
    }

    /**
     * Display a listing of incidents.
     * Filter by site: ?site_id=12
     * Super admin sees every site unless site_id is set. Other roles may filter only to a site they can access; without site_id they see their allowed sites.
     */
    public function index()
    {
        $incidents = $this->incidentService->list(
            withRelations: ['reportedBy', 'site', 'media'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback()
        );

        return IncidentResource::collection($incidents);
    }

    /**
     * Export incidents to Excel (same query-string filters/scope as index). Pagination params are ignored.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $request->query->remove('page');
        $request->query->remove('per_page');

        $incidents = $this->incidentService->list(
            withRelations: ['reportedBy', 'site', 'media'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback()
        );

        if ($incidents instanceof LengthAwarePaginator) {
            $incidents = $incidents->getCollection();
        } else {
            $incidents = collect($incidents);
        }

        $path = $this->incidentDataExport->build($incidents);
        $filename = 'incidents_export_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreIncidentRequest $request)
    {
        $data = $request->validated();
        $mediaPayload = $data['media'] ?? [];
        unset($data['media']);

        $data['site_id'] = $this->resolveAuthorizedSiteId($data['site_id'] ?? null);
        $data['reported_by_id'] = $request->user()->id;

        $incident = $this->incidentService->create($data);

        if (! empty($mediaPayload)) {
            $this->attachIncidentMedia($incident, $mediaPayload, $request->user()?->id);
        }

        return $this->responseResource(
            IncidentResource::make($incident->load(['reportedBy', 'site', 'media'])),
            ['message' => 'Incident created successfully'],
            201
        );
    }

    /**
     * Mobile create incident (minimal payload based on mobile screen).
     *
     * Body:
     * - incident_type (required)
     * - severity (required)
     * - description (required)
     * - location (optional; maps to specific_location)
     * - occurred_at (optional)
     *
     * Server fills: title, classification, status, reported_by_id.
     */
    public function storeMobile(StoreMobileIncidentRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $type = $validated['incident_type'];

        $data = [
            'site_id' => $user?->current_site_id,
            'title' => $type,
            'type' => $type,
            'classification' => $this->resolveMobileClassification($type),
            'severity' => (int) $validated['severity'],
            'status' => IncidentStatusEnum::REPORTED,
            'reported_by_id' => $user?->id,
            'description' => $validated['description'],
            'specific_location' => $validated['location'] ?? null,
            'occurred_at' => $validated['occurred_at'] ?? null,
        ];

        $data['site_id'] = $this->resolveAuthorizedSiteId($data['site_id']);

        $incident = $this->incidentService->create($data);

        return $this->responseResource(
            IncidentResource::make($incident->load(['reportedBy', 'site', 'media'])),
            ['message' => 'Incident created successfully'],
            201
        );
    }

    private function resolveMobileClassification(string $type): int
    {
        $t = mb_strtolower(trim($type));

        if (str_contains($t, 'near miss')) {
            return IncidentClassificationEnum::NEAR_MISS;
        }
        if (str_contains($t, 'environment')) {
            return IncidentClassificationEnum::ENVIRONMENT;
        }
        if (str_contains($t, 'property')) {
            return IncidentClassificationEnum::PROPERTY_DAMAGE;
        }
        if (str_contains($t, 'equipment')) {
            return IncidentClassificationEnum::EQUIPMENT_ASSET;
        }

        // "Safety Incident" (and any unknown) defaults to personnel.
        return IncidentClassificationEnum::PERSONNEL;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $incident = $this->incidentService->findFirst(['id' => $id], null, true);

        if (! $incident) {
            return $this->showMessage('Incident not found', 404);
        }

        $this->authorizeSiteAccessFor($incident);

        $this->incidentService->loadRelations($incident, ['reportedBy', 'site', 'media']);

        return IncidentResource::make($incident);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateIncidentRequest $request, string $id)
    {
        $incident = $this->incidentService->findFirst(['id' => $id], null, true);

        if (! $incident) {
            return $this->showMessage('Incident not found', 404);
        }

        $this->authorizeSiteAccessFor($incident);

        $data = $request->validated();
        $mediaPayload = $data['media'] ?? [];
        unset($data['media']);

        $this->authorizeDestinationSite($data);
        $incident = $this->incidentService->update($incident, $data);

        if (! empty($mediaPayload)) {
            $this->attachIncidentMedia($incident, $mediaPayload, $request->user()?->id);
        }

        return $this->responseResource(
            IncidentResource::make($incident->load(['reportedBy', 'site', 'media'])),
            ['message' => 'Incident updated successfully']
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $incident = $this->incidentService->findFirst(['id' => $id], null, true);

        if (! $incident) {
            return $this->showMessage('Incident not found', 404);
        }

        $this->authorizeSiteAccessFor($incident);

        $this->incidentService->delete($incident);

        return $this->showMessage('Incident deleted successfully');
    }

    /**
     * Get list of contributing factors (fixed list for frontend).
     */
    public function contributingFactors()
    {
        return $this->responseData([
            'contributing_factors' => ContributingFactorEnum::all(),
        ]);
    }

    /**
     * Download Excel template for filling incident data.
     * Template includes data validation (dropdowns) for type, classification, severity, status, violation, escalation_required.
     */
    public function downloadTemplate(): BinaryFileResponse
    {
        $path = $this->incidentTemplateExport->build();
        $filename = 'incidents_template_' . date('Y-m-d') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Upload filled incident template (Excel) and create incidents.
     * Optional: site_id to assign all imported incidents to a site. reported_by_id is set to current user.
     */
    public function import(ImportIncidentsRequest $request)
    {
        $options = [
            'site_id' => $this->resolveAuthorizedSiteId($request->validated('site_id')),
            'reported_by_id' => $request->user()?->id,
        ];

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::INCIDENTS,
            $options,
            (int) $request->user()->id
        );

        return $this->responseData(
            $this->queuedImportService->toAcceptedPayload($batch),
            202
        );
    }

    /**
     * Get incident statistics for dashboard cards.
     *
     * Returns: total, critical (severity), investigating, resolved, this_month (created_at in current month).
     *
     * Query params (optional):
     * - site_id (same access rules as the list)
     * - status, severity, classification, type
     */
    public function stats(Request $request)
    {
        $baseQuery = Incident::query();
        ($this->getSiteScopeCallback())($baseQuery);

        if ($request->has('type')) {
            $baseQuery->where('type', $request->input('type'));
        }
        if ($request->has('classification')) {
            $baseQuery->where('classification', $request->input('classification'));
        }
        if ($request->has('severity')) {
            $baseQuery->where('severity', $request->input('severity'));
        }
        if ($request->has('status')) {
            $baseQuery->where('status', $request->input('status'));
        }

        $total = (clone $baseQuery)->count();

        $critical = (clone $baseQuery)->where('severity', IncidentSeverityEnum::CRITICAL)->count();
        $investigating = (clone $baseQuery)->where('status', IncidentStatusEnum::INVESTIGATING)->count();
        $resolved = (clone $baseQuery)->where('status', IncidentStatusEnum::RESOLVED)->count();

        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $thisMonth = (clone $baseQuery)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        return $this->responseData([
            'total' => $total,
            'critical' => $critical,
            'investigating' => $investigating,
            'resolved' => $resolved,
            'this_month' => $thisMonth,
        ]);
    }

    /**
     * Move uploaded tmp files to permanent public storage and attach them as incident media rows.
     *
     * Expects tmp paths returned by POST /api/v1/media/upload-multiple.
     * Already-persisted full URLs (https://...) are also accepted and stored as-is
     * (they skip the tmp-move step).
     *
     * @param  Incident  $incident
     * @param  string[]  $paths    Raw values from the media[] request field
     * @param  int|null  $uploadedBy
     */
    private function attachIncidentMedia(Incident $incident, array $paths, ?int $uploadedBy): void
    {
        $folder = 'incidents/' . $incident->id;
        Storage::disk('public')->makeDirectory($folder);

        foreach ($paths as $raw) {
            if (! is_string($raw) || trim($raw) === '') {
                continue;
            }

            $raw = trim($raw);

            // Already a public URL — persist as-is without touching tmp disk
            if (preg_match('#^https?://#i', $raw)) {
                $incident->media()->create([
                    'file_url' => $raw,
                    'uploaded_by' => $uploadedBy,
                    'uploaded_at' => now(),
                ]);

                continue;
            }

            // Normalize tmp path: strip leading "storage/" or "tmp/" prefixes
            $normalized = ltrim(str_replace('\\', '/', $raw), '/');
            if (str_starts_with($normalized, 'storage/')) {
                $normalized = substr($normalized, strlen('storage/'));
            }
            if (str_starts_with($normalized, 'tmp/')) {
                $normalized = substr($normalized, strlen('tmp/'));
            }

            if (! MediaService::checkFileExistence('tmp', $normalized)) {
                throw ValidationException::withMessages([
                    'media' => [
                        "Temporary file not found or expired: {$raw}. "
                        . 'Upload your files first via POST /api/v1/media/upload-multiple and pass the returned paths in the media array.',
                    ],
                ]);
            }

            $movedPath = MediaService::move('tmp', 'public', $normalized, $folder, UploadKind::IMAGE);

            $incident->media()->create([
                'file_url' => asset('storage/' . $movedPath),
                'uploaded_by' => $uploadedBy,
                'uploaded_at' => now(),
            ]);
        }
    }
}
