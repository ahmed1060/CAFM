<?php

namespace App\Http\Controllers\Dashboard\OpenPpms;

use App\Enums\ExportBatchStatus;
use App\Enums\ExportBatchType;
use App\Enums\PermissionEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Exports\OpenPpmDataExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\OpenPpms\BulkOpenPpmRequest;
use App\Http\Requests\Dashboard\OpenPpms\DecidePpmHoldRequest;
use App\Http\Requests\Dashboard\OpenPpms\ExtendPpmHoldRequest;
use App\Http\Requests\Dashboard\WorkOrders\CompleteOpenPpmWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\SetOnHoldOpenPpmWorkOrderRequest;
use App\Http\Resources\Dashboard\OpenPpmDetailResource;
use App\Http\Resources\Dashboard\OpenPpmFromWorkOrderResource;
use App\Jobs\GenerateOpenPpmExportJob;
use App\Models\ExportBatch;
use App\Models\WorkOrder;
use App\QueryBuilders\BaseQueryBuilder;
use App\Services\PpmHoldService;
use App\Services\WorkOrderService;
use App\Support\AssignableTechnicianList;
use App\Support\ClientTime;
use App\Support\CorrectiveAssignableTechnicians;
use App\Support\DashboardDateRange;
use App\Support\OpenPpmExportQuery;
use App\Support\WorkOrderExecution;
use App\Support\WorkOrderTransitions;
use App\Support\WorkOrderVisibility;
use App\Traits\HandlesSiteScoping;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Open PPMs are work orders linked to a PPM plan (ppm_plan_id not null).
 */
class OpenPpmController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private WorkOrderService $workOrderService,
        private OpenPpmDataExport $openPpmDataExport,
    ) {
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_LIST)->only(['index', 'stats', 'export']);
        $this->middleware('permission:'.PermissionEnum::PPM_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EXECUTE)->only(['complete', 'setOnHold', 'extendHold']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_RESUME)->only(['setOnProgress']);
        $this->middleware('permission:'.PermissionEnum::PPM_HOLDS_DECIDE)->only(['decideHold', 'decideHoldExtension']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_ASSIGN)->only(['technicians', 'techniciansForWorkOrder']);
    }

    /**
     * Get PPM work orders linked to a plan.
     *
     * Default behavior returns only open PPM work orders.
     * When `status` is provided, filter directly on `work_orders.status`.
     *
     * Filters:
     * - location: matches linked asset `location_details` (partial, case-insensitive)
     * - spare_part_class: 1 = with spare parts, 2 = without spare parts
     * - search_key: wo_number, description, plan_number/name, or asset name/serial/location_details
     */
    public function index(Request $request)
    {
        $query = $this->openPpmsListQuery($request)
            ->with([
                'ppmPlan' => fn ($q) => $q->withTrashed(),
                'asset',
                'site',
                'department',
                'assignedTo',
                'systemLogs.actor.roles',
            ])
            ->orderBy('created_at', 'desc');

        // P1-39 (PERF-01, contract C6): always paged, per_page capped at 100.
        $workOrders = $query->paginate(BaseQueryBuilder::listPerPage() ?? 15);

        return OpenPpmFromWorkOrderResource::collection($workOrders);
    }

    /**
     * Export Open PPMs as Excel (same filters as index).
     *
     * Default: streams XLSX bytes immediately (same pattern as sites/export-full) so the
     * browser starts the download and gateways do not drop a long "build then send" request.
     * Pass ?async=1 / ?queue=1 to build in the background and poll status_url → download_url.
     */
    public function export(Request $request): StreamedResponse|JsonResponse
    {
        $options = $this->exportOptionsFromRequest($request);

        if ($request->boolean('async') || $request->boolean('queue')) {
            return $this->queueOpenPpmExport($request, $options);
        }

        $user = $request->user();
        $filename = 'open_ppms_export_' . date('Y-m-d_His') . '.xlsx';

        return response()->streamDownload(function () use ($user, $options) {
            if (function_exists('ini_set')) {
                @ini_set('memory_limit', '512M');
                @ini_set('zlib.output_compression', '0');
                @ini_set('display_errors', '0');
                @set_time_limit(0);
            }

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            try {
                $query = OpenPpmExportQuery::build($user, $options);
                $this->openPpmDataExport->buildFromQuery($query, 300, $options, $out);
            } catch (\Throwable $e) {
                report($e);
            } finally {
                if (is_resource($out)) {
                    fclose($out);
                }
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Accel-Buffering' => 'no',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function queueOpenPpmExport(Request $request, array $options): JsonResponse
    {
        $batch = ExportBatch::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $request->user()->id,
            'type' => ExportBatchType::OPEN_PPMS,
            'status' => ExportBatchStatus::PENDING,
            'options' => $options,
        ]);

        // P1-37: the job puts itself on the exports queue (Horizon's supervisor-exports).
        GenerateOpenPpmExportJob::dispatch($batch->id);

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
     * @return array<string, mixed>
     */
    private function exportOptionsFromRequest(Request $request): array
    {
        return array_filter([
            'status' => $request->input('status'),
            'frequency' => $request->input('frequency'),
            'service_class' => $request->input('service_class'),
            'search_key' => $request->input('search_key'),
            'location' => $request->input('location'),
            'spare_part_class' => $request->input('spare_part_class'),
            'site_id' => $request->input('site_id'),
            'date_preset' => $request->input('date_preset'),
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
        ], static fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Show one open PPM by work order id (work_order_type = PPM, with checklist and tasks).
     */
    public function show(string $id)
    {
        $workOrder = WorkOrder::query()
            ->where('work_order_type', \App\Enums\WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->with([
                'ppmPlan',
                'ppmPlan.checklists',
                'ppmPlan.checklists.maintenanceTasks.taskGroup',
                'ppmPlan.checklists.category.parent.parent',
                'maintenanceTasks.taskGroup',
                'asset',
                'asset.workPermits',
                'asset.workPermits.tasks',
                'site',
                'department',
                'assignedTo',
                'openPpmHold',
            ])
            ->find($id);

        if (! $workOrder) {
            return $this->showMessage('Open PPM not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);

        return new OpenPpmDetailResource($workOrder);
    }

    /**
     * Stats for Open PPM dashboard cards (work_orders where work_order_type = PPM).
     */
    public function stats(Request $request)
    {
        $base = WorkOrder::query()
            ->where('work_order_type', \App\Enums\WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->departmentVisibleTo($request->user());

        ($this->getSiteScopeCallback())($base);

        if ($request->filled('frequency')) {
            $base->whereHas('ppmPlan', fn ($q) => $q->where('frequency', $request->input('frequency')));
        }
        $this->applyOpenPpmServiceClassFilter($request, $base);

        $pending = (clone $base)->whereNull('completed_at')->where('status', \App\Enums\WorkOrderStatusEnum::SUBMITTED)->count();
        $assigned = (clone $base)->whereNull('completed_at')
            ->whereIn('status', [
                \App\Enums\WorkOrderStatusEnum::ASSIGNED,
                \App\Enums\WorkOrderStatusEnum::RESPONDING,
                \App\Enums\WorkOrderStatusEnum::REASSIGNED,
            ])->count();
        $inProgress = (clone $base)->whereNull('completed_at')->where('status', \App\Enums\WorkOrderStatusEnum::IN_PROGRESS)->count();
        $completed = (clone $base)->whereNotNull('completed_at')->count();
        $overdue = (clone $base)->whereNull('completed_at')
            ->where('status', '!=', \App\Enums\WorkOrderStatusEnum::CLOSED)
            ->pastPpmDeadline()
            ->count();
        $total = (clone $base)->count();

        return $this->responseData([
            'total' => $total,
            'pending' => $pending,
            'assigned' => $assigned,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'overdue' => $overdue,
        ]);
    }

    /**
     * List technicians for a specific open PPM (assign screen).
     * GET /open-ppms/{id}/technicians
     *
     * Same contract as corrective technicians: site_id is optional (resolved from the
     * work order / account access), and the response includes meta pagination.
     *
     * Query: page (default 1), per_page (default 10, max 100), department_id, site_id, search_key.
     */
    public function techniciansForWorkOrder(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $workOrder = $this->findOpenPpmOrFail((int) $id);
        if ($workOrder instanceof JsonResponse) {
            return $workOrder;
        }

        $this->authorizeSiteAccessFor($workOrder);

        $siteIds = AssignableTechnicianList::resolveSiteIds($request, $user, $workOrder);

        return $this->responseData(AssignableTechnicianList::paginatedPayload(
            $request,
            $user,
            $siteIds,
            CorrectiveAssignableTechnicians::departmentIdsForWorkOrder($workOrder)
        ));
    }

    /**
     * List technicians for open PPM assignment UI.
     * GET /open-ppms/technicians
     *
     * Query:
     * - work_order_id (preferred on assign page)
     * - site_id (optional; resolved from work order / account access when omitted)
     * - department_id, search_key
     * - page (default 1), per_page (default 10, max 100)
     */
    public function technicians(Request $request): JsonResponse
    {
        $user = $request->user();
        $workOrder = null;
        $forcedDepartmentIds = [];

        if ($request->filled('work_order_id')) {
            $workOrder = $this->findOpenPpmOrFail((int) $request->input('work_order_id'));
            if ($workOrder instanceof JsonResponse) {
                return $workOrder;
            }

            $this->authorizeSiteAccessFor($workOrder);
            $forcedDepartmentIds = CorrectiveAssignableTechnicians::departmentIdsForWorkOrder($workOrder);
        }

        $siteIds = AssignableTechnicianList::resolveSiteIds($request, $user, $workOrder);

        return $this->responseData(AssignableTechnicianList::paginatedPayload(
            $request,
            $user,
            $siteIds,
            $forcedDepartmentIds
        ));
    }

    /**
     * Bulk assign open PPMs to a technician, or bulk delete them.
     *
     * Body:
     * - action: "assign" | "delete"
     * - ids: [work_order_id, ...]
     * - assigned_to: technician user id (required when action=assign)
     */
    public function bulk(BulkOpenPpmRequest $request): JsonResponse
    {
        $data = $request->validated();
        $action = $data['action'];
        $user = $request->user();

        if ($action === 'assign' && ! $user->can(PermissionEnum::WORK_ORDERS_ASSIGN)) {
            abort(403, 'You do not have permission to assign work orders.');
        }

        if ($action === 'delete' && ! $user->can(PermissionEnum::WORK_ORDERS_DELETE)) {
            abort(403, 'You do not have permission to delete work orders.');
        }

        $result = $this->workOrderService->bulkOpenPpm(
            ids: array_map('intval', $data['ids']),
            action: $action,
            assignedTo: isset($data['assigned_to']) ? (int) $data['assigned_to'] : null,
            actorId: (int) $user->id,
            allowedSiteIds: $user->getAllowedSiteIds(),
            actor: $user,
        );

        return $this->responseData([
            ...$result,
            'message' => 'Bulk action completed',
        ]);
    }

    /**
     * Complete open PPM (closed). Body: optional notes, optional photos (tmp paths).
     * All checklist tasks must be completed; at least one image required (as for corrective).
     */
    public function complete(CompleteOpenPpmWorkOrderRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Open PPM not found', 404);
        }

        if ($workOrder->work_order_type !== WorkOrderTypeEnum::PPM || $workOrder->ppm_plan_id === null) {
            return $this->showMessage('Open PPM not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        // Before the photos are attached: a PPM on hold is resumed first.
        WorkOrderTransitions::assertMayLeaveHold(WorkOrderTransitions::COMPLETE_OPEN_PPM, $workOrder);

        $data = $request->validated();

        if (! empty($data['photos']) && is_array($data['photos'])) {
            $this->workOrderService->attachPhotos($workOrder, $data['photos']);
            $workOrder = $workOrder->fresh();
        }

        $notes = isset($data['notes']) ? $data['notes'] : null;

        $workOrder = $this->workOrderService->completeOpenPpm($workOrder, $notes);

        $this->workOrderService->loadRelations($workOrder, [
            'site',
            'building',
            'floor',
            'assignedTo',
            'ppmPlan',
            'asset',
            'systemLogs.actor.roles',
        ]);

        return $this->responseResource(
            OpenPpmFromWorkOrderResource::make($workOrder),
            ['message' => 'Open PPM closed successfully']
        );
    }

    /**
     * Resume an open PPM work order from on-hold back to in-progress. For whoever has
     * work_orders.resume and sees the PPM; being its technician is not enough (CC-24).
     */
    public function setOnProgress(string $id): JsonResponse
    {
        $workOrder = $this->workOrderService->setOnProgressOpenPpm($this->findHoldWorkOrder($id));

        $this->workOrderService->loadRelations($workOrder, [
            'site',
            'building',
            'floor',
            'assignedTo',
            'ppmPlan',
            'asset',
            'systemLogs.actor.roles',
        ]);

        return $this->responseResource(
            OpenPpmFromWorkOrderResource::make($workOrder),
            ['message' => 'Open PPM resumed to in progress']
        );
    }

    /**
     * Set open PPM work order on hold (reason + remarks required).
     */
    public function setOnHold(SetOnHoldOpenPpmWorkOrderRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Open PPM not found', 404);
        }

        if ($workOrder->work_order_type !== WorkOrderTypeEnum::PPM || $workOrder->ppm_plan_id === null) {
            return $this->showMessage('Open PPM not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $validated = $request->validated();

        $workOrder = $this->workOrderService->setOnHoldOpenPpm(
            $workOrder,
            $request->reasonText(),
            $validated['remarks'],
            $validated['reason_code'] ?? null,
            ClientTime::parse($validated['expected_until'] ?? null),
        );

        $this->workOrderService->loadRelations($workOrder, [
            'site',
            'building',
            'floor',
            'assignedTo',
            'ppmPlan',
            'asset',
            'systemLogs.actor.roles',
            'openPpmHold',
        ]);

        return $this->responseResource(
            OpenPpmFromWorkOrderResource::make($workOrder),
            ['message' => 'Open PPM set on hold']
        );
    }

    /**
     * A supervisor approves or rejects the open hold of a PPM (CC-23). Approving a reason other
     * than a spare part stops its time from now; rejecting counts as if there had been no hold.
     */
    public function decideHold(DecidePpmHoldRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->findHoldWorkOrder($id);
        $validated = $request->validated();

        $workOrder = app(PpmHoldService::class)->decide(
            $workOrder,
            (bool) $validated['approve'],
            $validated['note'] ?? null,
            ClientTime::parse($validated['expected_until'] ?? null),
            $request->user(),
        );

        return $this->holdResponse($workOrder, (bool) $validated['approve'] ? 'Hold approved' : 'Hold rejected');
    }

    /** The technician asks for more hold time; a supervisor has to approve it. */
    public function extendHold(ExtendPpmHoldRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->findHoldWorkOrder($id, false);
        app(WorkOrderExecution::class)->authorize($request, $workOrder);
        $validated = $request->validated();

        $workOrder = app(PpmHoldService::class)->requestExtension(
            $workOrder,
            ClientTime::parse($validated['expected_until']),
            $validated['note'],
            $request->user(),
        );

        return $this->holdResponse($workOrder, 'More hold time asked for');
    }

    /** A supervisor approves or rejects more hold time. */
    public function decideHoldExtension(DecidePpmHoldRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->findHoldWorkOrder($id);
        $validated = $request->validated();

        $workOrder = app(PpmHoldService::class)->decideExtension(
            $workOrder,
            (bool) $validated['approve'],
            $validated['note'] ?? null,
            $request->user(),
        );

        return $this->holdResponse($workOrder, (bool) $validated['approve'] ? 'More hold time approved' : 'More hold time rejected');
    }

    /**
     * An open PPM the user may act on: in their sites, and for a decision, in a department they see.
     */
    private function findHoldWorkOrder(string $id, bool $forDecision = true): WorkOrder
    {
        $workOrder = WorkOrder::query()
            ->whereKey($id)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->first();

        if (! $workOrder) {
            abort(404, 'Open PPM not found');
        }

        $this->authorizeSiteAccessFor($workOrder);

        if ($forDecision && ! WorkOrderVisibility::canSee(request()->user(), $workOrder)) {
            abort(404, 'Open PPM not found');
        }

        return $workOrder;
    }

    private function holdResponse(WorkOrder $workOrder, string $message): JsonResponse
    {
        $this->workOrderService->loadRelations($workOrder, [
            'site',
            'building',
            'floor',
            'assignedTo',
            'ppmPlan',
            'asset',
            'openPpmHold',
        ]);

        return $this->responseResource(
            OpenPpmFromWorkOrderResource::make($workOrder),
            ['message' => $message]
        );
    }

    /**
     * Shared list/export query (site scope + filters). Relations/order applied by callers.
     *
     * @return Builder<\App\Models\WorkOrder>
     */
    private function openPpmsListQuery(Request $request): Builder
    {
        $query = WorkOrder::query()
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id')
            ->departmentVisibleTo($request->user());

        ($this->getSiteScopeCallback())($query);

        if ($request->filled('status') && (int) $request->input('status') === \App\Enums\WorkOrderStatusEnum::OVERDUE) {
            $query->whereNull('completed_at')
                ->where('status', '!=', \App\Enums\WorkOrderStatusEnum::CLOSED)
            ->pastPpmDeadline();
        } elseif ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        } else {
            $query->whereNull('completed_at')
                ->where(fn ($q) => $q
                    ->whereIn('status', [
                        \App\Enums\WorkOrderStatusEnum::SUBMITTED,
                        \App\Enums\WorkOrderStatusEnum::ASSIGNED,
                        \App\Enums\WorkOrderStatusEnum::RESPONDING,
                        \App\Enums\WorkOrderStatusEnum::IN_PROGRESS,
                    ])
                    // CC-28: a PPM on hold shows here too while it waits for a new technician.
                    ->orWhere(fn ($held) => $held
                        ->where('status', \App\Enums\WorkOrderStatusEnum::ON_HOLD)
                        ->whereNull('assigned_to')
                        ->whereNotNull('technician_unavailable_at')));
        }

        if ($request->filled('frequency')) {
            $query->whereHas('ppmPlan', fn ($q) => $q->where('frequency', $request->input('frequency')));
        }

        $dateRange = DashboardDateRange::resolveOptional($request);
        if ($dateRange !== null) {
            $query->whereBetween('ppm_due_date', [$dateRange['start'], $dateRange['end']]);
        }

        $this->applyOpenPpmServiceClassFilter($request, $query);
        $this->applyOpenPpmLocationFilter($request->input('location'), $query);
        $this->applyOpenPpmSparePartClassFilter($request->input('spare_part_class'), $query);

        $searchKey = $request->input('search_key');
        if ($searchKey !== null && $searchKey !== '') {
            $term = trim((string) $searchKey);
            if ($term !== '') {
                $query->where(function ($q) use ($term) {
                    \App\Support\TranslatableSearch::whereLike($q, 'wo_number', $term);
                    \App\Support\TranslatableSearch::whereLike($q, 'description', $term, 'or');
                    $q->orWhereHas('ppmPlan', function ($p) use ($term) {
                        \App\Support\TranslatableSearch::whereLike($p, 'plan_number', $term);
                        \App\Support\TranslatableSearch::apply($p, ['name'], $term, 'or');
                    })->orWhereHas('asset', function ($a) use ($term) {
                        \App\Support\TranslatableSearch::whereLike($a, 'location_details', $term);
                        \App\Support\TranslatableSearch::whereLike($a, 'serial_number', $term, 'or');
                        \App\Support\TranslatableSearch::apply($a, ['name'], $term, 'or');
                    });
                });
            }
        }

        return $query;
    }

    /**
     * Filter by whether the open PPM has spare parts (work_order_spare_parts).
     * spare_part_class: 1 = with, 2 = without.
     *
     * @param  mixed  $sparePartClass
     * @param  Builder<\App\Models\WorkOrder>  $query
     */
    private function applyOpenPpmSparePartClassFilter(mixed $sparePartClass, Builder $query): void
    {
        if ($sparePartClass === null || $sparePartClass === '') {
            return;
        }

        $value = (int) $sparePartClass;
        if ($value === \App\Enums\SparePartClassEnum::WITH) {
            $query->whereHas('workOrderSpareParts');

            return;
        }

        if ($value === \App\Enums\SparePartClassEnum::WITHOUT) {
            $query->whereDoesntHave('workOrderSpareParts');

            return;
        }

        abort(422, 'Invalid spare_part_class. Use 1 (with spare parts) or 2 (without spare parts).');
    }

    /**
     * Filter open PPM work orders by linked asset location_details.
     *
     * @param  mixed  $location
     * @param  Builder<\App\Models\WorkOrder>  $query
     */
    private function applyOpenPpmLocationFilter(mixed $location, Builder $query): void
    {
        if ($location === null || $location === '') {
            return;
        }

        $term = trim((string) $location);
        if ($term === '') {
            return;
        }

        $query->whereHas('asset', function ($q) use ($term) {
            \App\Support\TranslatableSearch::whereLike($q, 'location_details', $term);
        });
    }

    /**
     * Filter open PPM work orders by linked plan's service_class (soft/hard).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\WorkOrder>  $query
     */
    private function applyOpenPpmServiceClassFilter(Request $request, $query): void
    {
        $serviceClass = $this->resolveOpenPpmServiceClassInput($request);
        if ($serviceClass === null) {
            return;
        }

        $query->whereHas('ppmPlan', fn ($q) => $q->ofServiceClass($serviceClass));
    }

    /**
     * Accepts query param service_class: "soft", "hard", 1, or 2.
     */
    private function resolveOpenPpmServiceClassInput(Request $request): ?int
    {
        if (! $request->filled('service_class')) {
            return null;
        }

        $raw = $request->input('service_class');

        if (is_numeric($raw)) {
            $v = (int) $raw;
            if (in_array($v, ServiceClassEnum::all(), true)) {
                return $v;
            }
            abort(422, 'Invalid service_class. Use 1 (soft), 2 (hard), soft, or hard.');
        }

        $slug = strtolower(trim((string) $raw));
        if ($slug === 'soft') {
            return ServiceClassEnum::SOFT;
        }
        if ($slug === 'hard') {
            return ServiceClassEnum::HARD;
        }

        abort(422, 'Invalid service_class. Use soft or hard.');
    }

    /**
     * @return WorkOrder|JsonResponse
     */
    private function findOpenPpmOrFail(int $id): WorkOrder|JsonResponse
    {
        $workOrder = WorkOrder::query()->find($id);
        if (! $workOrder || $workOrder->work_order_type !== WorkOrderTypeEnum::PPM || $workOrder->ppm_plan_id === null) {
            return $this->showMessage('Open PPM not found', 404);
        }

        return $workOrder;
    }
}
