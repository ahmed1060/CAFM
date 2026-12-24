<?php

namespace App\Http\Controllers\Dashboard\Incidents;

use App\Enums\ContributingFactorEnum;
use App\Enums\ExportBatchType;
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
use App\Services\IncidentMediaService;
use App\Services\IncidentService;
use App\Services\QueuedImportService;
use App\Support\QueuedListExport;
use App\Support\WritesListExport;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IncidentController extends Controller implements WritesListExport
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
        private QueuedImportService $queuedImportService,
        private IncidentMediaService $incidentMediaService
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
    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        // P1-39 (PERF-09): ?async=1 builds the file on the exports queue; poll the returned status_url.
        if (QueuedListExport::wanted($request)) {
            return QueuedListExport::queue($request, ExportBatchType::INCIDENTS);
        }

        $export = $this->writeExportFile($request);

        return response()->download($export['path'], $export['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array{path: string, rows: int, filename: string}
     */
    public function writeExportFile(Request $request): array
    {
        $request->query->remove('page');
        $request->query->remove('per_page');

        $incidents = $this->incidentService->list(
            withRelations: ['reportedBy', 'site', 'media'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback(),
            paginate: false
        );

        $path = $this->incidentDataExport->build($incidents);

        return [
            'path' => $path,
            'rows' => $this->incidentDataExport->rowsWritten,
            'filename' => 'incidents_export_' . date('Y-m-d') . '.xlsx',
        ];
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreIncidentRequest $request)
    {
        $data = $request->validated();
        $mediaPayload = $data['media'] ?? [];
        unset($data['media']);

        $data['site_id'] = $this->requireIncidentSite($data['site_id'] ?? null);
        $data['reported_by_id'] = $request->user()->id;

        $incident = $this->incidentService->create($data);

        if (! empty($mediaPayload)) {
            $this->incidentMediaService->attach($incident, $mediaPayload, $request->user()?->id);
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

        $data['site_id'] = $this->requireIncidentSite($data['site_id']);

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

        // Builds before P1-20 sent the classification's number ("1" to "7").
        if (ctype_digit($t) && in_array((int) $t, IncidentClassificationEnum::all(), true)) {
            return (int) $t;
        }

        // The app sends its English label ("Process Deviation", "Security"...).
        // Labels are matched by keyword, so older wording such as "Safety Incident" still works.
        $keywords = [
            'near miss' => IncidentClassificationEnum::NEAR_MISS,
            'environment' => IncidentClassificationEnum::ENVIRONMENT,
            'property' => IncidentClassificationEnum::PROPERTY_DAMAGE,
            'equipment' => IncidentClassificationEnum::EQUIPMENT_ASSET,
            'deviation' => IncidentClassificationEnum::PROCESS_DEVIATION,
            'security' => IncidentClassificationEnum::SECURITY,
        ];
        foreach ($keywords as $keyword => $classification) {
            if (str_contains($t, $keyword)) {
                return $classification;
            }
        }

        // "Personnel", "Safety Incident" and any unknown wording stay personnel.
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
        $removedMediaIds = $data['removed_media_ids'] ?? [];
        unset($data['media'], $data['removed_media_ids']);

        $this->authorizeDestinationSite($data);
        $incident = $this->incidentService->update($incident, $data);

        // FRM-05: photos removed in the form are deleted; photos sent back are not duplicated.
        $this->incidentMediaService->remove($incident, $removedMediaIds);
        if (! empty($mediaPayload)) {
            $this->incidentMediaService->attach($incident, $mediaPayload, $request->user()?->id);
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
            'site_id' => $this->requireIncidentSite($request->validated('site_id')),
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
     * INT-04: every incident belongs to a site, so the site's people see it and are told about it.
     */
    private function requireIncidentSite(?int $siteId): int
    {
        $resolved = $this->resolveAuthorizedSiteId($siteId);
        if ($resolved === null) {
            throw ValidationException::withMessages(['site_id' => 'Select a site.']);
        }

        return $resolved;
    }
}
