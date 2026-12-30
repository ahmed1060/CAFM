<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Dashboard\OpenPpms\OpenPpmController;
use App\Http\Requests\Dashboard\WorkOrders\AssignCorrectiveWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\CompleteCorrectiveWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\CompleteOpenPpmWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\ReassignSameTechnicianRequest;
use App\Http\Requests\Dashboard\WorkOrders\SetOnHoldCorrectiveWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\StoreCorrectiveWorkOrderRequest;
use App\Http\Requests\Dashboard\WorkOrders\StoreSparePartsRequestRequest;
use App\Http\Requests\Dashboard\WorkOrders\UpdateCorrectiveWorkOrderRequest;
use App\Http\Resources\Dashboard\CorrectiveWorkOrderListResource;
use App\Http\Resources\Dashboard\CorrectiveWorkOrderResource;
use App\Http\Resources\Dashboard\WorkOrderSparePartsRequestResource;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\CorrectiveWorkOrderService;
use App\Services\Industrial\MachineOnRequestGuard;
use App\Services\Industrial\SiteDomainGuard;
use App\Services\WorkOrderService;
use App\Support\AssignableTechnicianList;
use App\Support\CorrectiveAssignableTechnicians;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Support\DashboardDateRange;
use App\Support\LocationHierarchy;
use App\Support\PublicErrorMessage;
use App\Support\WorkOrderExecution;
use App\Support\WorkOrderLocationSearch;
use App\Support\WorkOrderTransitions;
use App\Traits\HandlesSiteScoping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CorrectiveWorkOrderController extends Controller
{
    use HandlesSiteScoping;

    public function __construct(
        private CorrectiveWorkOrderService $correctiveWorkOrderService,
        private OpenPpmController $openPpmController
    ) {
        $this->middleware('current.site')->only(['index', 'store']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_VIEW_LIST)->only(['index', 'stats']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_CREATE)->only(['store']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_VIEW_DETAILS)->only(['show']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_EDIT)->only(['update']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_DELETE)->only(['destroy']);
        // P1-18 (D6): one assign and one execute permission for correctives and PPMs.
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_ASSIGN)->only(['assign', 'technicians', 'techniciansForWorkOrder']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EXECUTE)->only(['responding', 'start', 'complete', 'setOnHold', 'createSparePartsRequest']);
        // CC-24: resuming is not the technician's; it has its own permission.
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_RESUME)->only(['setOnProgress']);
        // Sending finished work back is an assignment: a technician has change_status, not assign.
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_ASSIGN)->only(['reassignSameTechnician']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_CHANGE_STATUS)->only(['reassignSameTechnician']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_CLOSE)->only(['close']);
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_VIEW_DETAILS)->only(['getSparePartsRequests']);
    }

    /**
     * Display a listing of corrective work orders. Site-scoped; filter by status (and other filterable params) via query string.
     * Params sent directly: e.g. ?page=1&status=1 or ?status=2&assigned_to=5
     * Department filter: ?department_id=3 (department-scoped users may only filter within their departments)
     * Location filters: ?building_id=12&unit_id=34
     * Search: ?search_key=25-Building 312-Gardenia (unit-building-site path) or WO number / description / location piece.
     * Date filter applies only when date_preset or both start_date and end_date are provided.
     * For client users: only return work orders where created_by = current user.
     */
    public function index()
    {
        $user = request()->user();
        $isOverdue = request()->filled('status') && (int) request()->input('status') === WorkOrderStatusEnum::OVERDUE;

        if ($isOverdue) {
            request()->query->remove('status');
        }

        // Apply department filter in callback (with assigner-scope checks); avoid double-filtering via BaseQueryBuilder.
        $departmentId = request()->filled('department_id') ? (int) request()->input('department_id') : null;
        request()->query->remove('department_id');
        request()->request->remove('department_id');

        // Handle location-aware search ourselves (BaseQueryBuilder only hits wo_number/description).
        $searchKey = request()->input('search_key');
        request()->query->remove('search_key');
        request()->request->remove('search_key');

        $dateRange = DashboardDateRange::resolveOptional(request());

        $callback = null;

        if ($user->hasRole(UserRoleEnum::CLIENT_USER)) {
            $callback = function ($query) use ($user, $isOverdue, $dateRange, $searchKey, $departmentId) {
                $query->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE);
                $query->where('created_by', $user->id);
                $this->applyDepartmentIdFilter($query, $departmentId, $user);
                if ($dateRange !== null) {
                    $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
                }
                if ($isOverdue) {
                    $query->whereNull('completed_at')
                        ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
                        ->whereNotNull('target_resolution_at')
                        ->where('target_resolution_at', '<', now());
                }
                WorkOrderLocationSearch::apply($query, $searchKey);
            };
        } else {
            $siteScopeCallback = $this->getSiteScopeCallback();
            $callback = function ($query) use ($siteScopeCallback, $isOverdue, $dateRange, $searchKey, $user, $departmentId) {
                $query->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE);
                $siteScopeCallback($query);
                CorrectiveWorkOrderDepartmentScope::applyListScope($query, $user);
                $this->applyDepartmentIdFilter($query, $departmentId, $user);
                if ($dateRange !== null) {
                    $query->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);
                }
                if ($isOverdue) {
                    $query->whereNull('completed_at')
                        ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
                        ->whereNotNull('target_resolution_at')
                        ->where('target_resolution_at', '<', now());
                }
                WorkOrderLocationSearch::apply($query, $searchKey);
            };
        }

        $workOrders = $this->correctiveWorkOrderService->list(
            withRelations: ['site', 'department', 'departmentCategory', 'building', 'floor', 'unit', 'reportedBy', 'assignedTo', 'systemLogs.actor.roles'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $callback
        );

        return CorrectiveWorkOrderListResource::collection($workOrders);
    }

    /**
     * Store a newly created corrective work order. Non-admin: site_id from current_site_id.
     */
    public function store(StoreCorrectiveWorkOrderRequest $request): JsonResponse
    {
        $data = $request->validated();

        LocationHierarchy::normalizeWorkOrderLocation($data);

        $data['work_order_type'] = WorkOrderTypeEnum::CORRECTIVE;

        // V7 / CAFM Industrial (S2, decision M2): scan-only sites; records how the machine was given.
        // Merge #10: the request sets site_id and ActiveExists::asset($siteId) checks the machine's site (Phase 1).
        // IC-11 (owner, 24 Dec): a client user puts only an Industrial machine on a request.
        app(MachineOnRequestGuard::class)->assertClientMayPick($data['asset_id'] ?? null, $request->user());
        app(MachineOnRequestGuard::class)->applyScanRule($data, $request->user(), $request->input('scan_token'), $request->input('machine_note'));
        // Owner decision #11 (Dec 22): the request's domain; an Industrial one on a Hard department needs its asset.
        app(SiteDomainGuard::class)->applyToRequest($data, $request->input('request_domain'));

        $user = $request->user();
        if (empty($data['created_by'])) {
            $data['created_by'] = $user->id;
        }

        if (empty($data['reported_by'])) {
            $data['reported_by'] = $user->id;
        }

        $workOrder = $this->correctiveWorkOrderService->create($data);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder->load(['site', 'department', 'departmentCategory', 'building', 'floor', 'unit', 'createdBy', 'reportedBy', 'systemLogs.actor.roles'])),
            ['message' => 'Corrective work order created successfully'],
            201
        );
    }

    /**
     * Display the specified corrective work order.
     */
    public function show(string $work_order)
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $work_order], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $this->correctiveWorkOrderService->loadRelations($workOrder, [
            'site',
            'department',
            'departmentCategory',
            'building',
            'floor',
            'unit',
            'createdBy',
            'reportedBy',
            'assignedTo',
            'asset',
            'assignment.assignedToUser',
            'assignment.assignedByUser',
            'statusHistory.changedByUser',
            'sparePartsRequests.requestedByUser',
            'media',
            'systemLogs.actor.roles',
        ]);

        return CorrectiveWorkOrderResource::make($workOrder);
    }

    /**
     * Update the specified corrective work order.
     */
    public function update(UpdateCorrectiveWorkOrderRequest $request, string $work_order): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $work_order], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        if ($workOrder->assigned_to !== null) {
            return $this->showMessage('This request can only be edited before assignment.', 403);
        }

        $data = $request->validated();
        if (! $request->user()->isSuperAdminOrCompanyAdmin()) {
            unset($data['site_id']);
        }

        $this->authorizeDestinationSite($data);
        $data['site_id'] ??= $workOrder->site_id;
        LocationHierarchy::normalizeWorkOrderLocation($data);

        // Merge #10: the request checks the machine's site (ActiveExists::asset, Phase 1).
        if (array_key_exists('asset_id', $data)) {
            // V7 / CAFM Industrial (S2, decision M2)
            if ((int) ($data['asset_id'] ?? 0) !== (int) $workOrder->asset_id) {
                app(MachineOnRequestGuard::class)->assertClientMayPick($data['asset_id'] ?? null, $request->user());
                $scanData = $data + ['site_id' => $workOrder->site_id, 'department_id' => $workOrder->department_id];
                app(MachineOnRequestGuard::class)->applyScanRule($scanData, $request->user(), $request->input('scan_token'), $request->input('machine_note'));
                $data['machine_source'] = $scanData['machine_source'];
                $data['machine_note'] = $scanData['machine_note'];
            }
        }

        // Owner decision #11 (Dec 22): work out the domain again when what it rests on changes.
        if (array_intersect(['asset_id', 'department_id', 'site_id', 'request_domain'], array_keys($request->validated())) !== []) {
            $domainData = $data + [
                'asset_id' => $workOrder->asset_id,
                'department_id' => $workOrder->department_id,
            ];
            app(SiteDomainGuard::class)->applyToRequest(
                $domainData,
                $data['request_domain'] ?? $workOrder->request_domain
            );
            $data['request_domain'] = $domainData['request_domain'];
        }

        $workOrder = $this->correctiveWorkOrderService->update($workOrder, $data);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder->load(['site', 'building', 'floor', 'unit', 'createdBy', 'reportedBy', 'assignedTo', 'systemLogs.actor.roles'])),
            ['message' => 'Corrective work order updated successfully']
        );
    }

    /**
     * Remove the specified corrective work order.
     */
    public function destroy(string $work_order): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $work_order], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $this->correctiveWorkOrderService->delete($workOrder);

        return $this->showMessage('Corrective work order deleted successfully');
    }

    /**
     * Assign corrective work order to a technician.
     */
    public function assign(AssignCorrectiveWorkOrderRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $assignedTo = (int) $request->validated()['assigned_to'];
        $assignedBy = $request->user()?->id ?? $workOrder->created_by;

        /** @var \App\Models\WorkOrder $workOrder */
        $workOrder = $this->correctiveWorkOrderService->assign($workOrder, $assignedTo, $assignedBy);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder->load(['site', 'building', 'floor', 'createdBy', 'reportedBy', 'assignedTo', 'assignment.assignedToUser', 'assignment.assignedByUser', 'statusHistory.changedByUser', 'systemLogs.actor.roles'])),
            ['message' => 'Corrective work order assigned successfully']
        );
    }

    /**
     * Set status to responding.
     */
    public function responding(string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $workOrder = $this->correctiveWorkOrderService->setResponding($workOrder);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Corrective work order status updated to responding']
        );
    }

    /**
     * Start work (status in_progress).
     */
    public function start(string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $workOrder = $this->correctiveWorkOrderService->start($workOrder);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Work started']
        );
    }

    /**
     * Complete work (status pending_review).
     * Body: optional `notes`, optional `photos` (tmp paths). At least one image required via photos or existing media.
     * For Open PPM work orders, delegates to the same handler as POST open-ppms/{id}/complete.
     */
    public function complete(CompleteCorrectiveWorkOrderRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        // Same Open PPM rules as POST open-ppms/{id}/complete → OpenPpmController::complete
        if ($this->isOpenPpmWorkOrder($workOrder)) {
            /** @var CompleteOpenPpmWorkOrderRequest $ppmRequest */
            $ppmRequest = CompleteOpenPpmWorkOrderRequest::createFrom($request);
            $ppmRequest->setContainer(app())->setRedirector(app('redirect'));
            $ppmRequest->validateResolved();

            return $this->openPpmController->complete($ppmRequest, $id);
        }

        // Before the photos are attached: work on hold is resumed first.
        WorkOrderTransitions::assertMayLeaveHold(WorkOrderTransitions::COMPLETE, $workOrder);

        $data = $request->validated();

        if (! empty($data['photos']) && is_array($data['photos'])) {
            $this->correctiveWorkOrderService->attachPhotos($workOrder, $data['photos']);
            $workOrder = $workOrder->fresh();
        }

        $notes = isset($data['notes']) ? $data['notes'] : null;

        $workOrder = $this->correctiveWorkOrderService->complete($workOrder, $notes);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Corrective work order completed and pending review']
        );
    }

    /**
     * Set corrective work order on hold.
     * For Open PPM work orders, delegates to the same handler as POST open-ppms/{id}/set-on-hold.
     */
    public function setOnHold(SetOnHoldCorrectiveWorkOrderRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        // CC-23: a PPM with a plan follows the PPM hold rules (its free text counts as "other",
        // so its time keeps running until a supervisor approves).
        if ((int) $workOrder->work_order_type === WorkOrderTypeEnum::PPM && $workOrder->ppm_plan_id !== null) {
            $workOrder = app(WorkOrderService::class)->setOnHoldOpenPpm(
                $workOrder,
                $request->validated()['reason'],
                $request->validated()['remarks']
            );

            return $this->responseResource(
                CorrectiveWorkOrderResource::make($workOrder),
                ['message' => 'Open PPM set on hold']
            );
        }

        $workOrder = $this->correctiveWorkOrderService->setOnHold(
            $workOrder,
            $request->validated()['reason'],
            $request->validated()['remarks']
        );

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Corrective work order set on hold']
        );
    }

    /**
     * Resume a corrective work order from on-hold back to in-progress.
     */
    public function setOnProgress(string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $workOrder = $this->correctiveWorkOrderService->setOnProgress($workOrder);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Corrective work order resumed to in progress']
        );
    }

    /**
     * Close corrective work order (from pending_review).
     */
    public function close(string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        // P1-18 (D6c): a client user closes only requests they reported.
        $user = request()->user();
        if ($user->hasRole(UserRoleEnum::CLIENT_USER)
            && (int) $workOrder->reported_by !== (int) $user->id
            && (int) $workOrder->created_by !== (int) $user->id) {
            abort(403, 'You can only close requests you reported.');
        }

        $workOrder = $this->correctiveWorkOrderService->close($workOrder);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Corrective work order closed']
        );
    }

    /**
     * Supervisor action: re-assign to the SAME technician (send back from pending review).
     * Body: required remarks.
     */
    public function reassignSameTechnician(ReassignSameTechnicianRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $remarks = $request->validated()['remarks'];
        $changedBy = $request->user()?->id ?? $workOrder->created_by;

        $workOrder = $this->correctiveWorkOrderService->reassignSameTechnician($workOrder, $remarks, (int) $changedBy);

        $this->correctiveWorkOrderService->loadRelations($workOrder, [
            'site',
            'building',
            'floor',
            'createdBy',
            'reportedBy',
            'assignedTo',
            'asset',
            'assignment.assignedToUser',
            'assignment.assignedByUser',
            'statusHistory.changedByUser',
            'media',
            'systemLogs.actor.roles',
        ]);

        return $this->responseResource(
            CorrectiveWorkOrderResource::make($workOrder),
            ['message' => 'Corrective work order re-assigned to the same technician']
        );
    }

    /**
     * Get statistics for corrective work orders created by the current user.
     * GET /api/v1/corrective-work-orders/stats
     *
     * Optional filters: site_id, status, department_id
     */
    public function stats(Request $request): JsonResponse
    {
        $user = $request->user();

        // Base query: corrective work orders created by current user
        $baseQuery = WorkOrder::query()
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->where('created_by', $user->id);

        // Optional filters
        if ($request->has('site_id')) {
            $baseQuery->where('site_id', $request->input('site_id'));
        }
        if ($request->has('status')) {
            $baseQuery->where('status', $request->input('status'));
        }
        if ($request->filled('department_id')) {
            $this->applyDepartmentIdFilter($baseQuery, (int) $request->input('department_id'), $user);
        }

        // Latest 5 corrective work orders (for UI list), shaped like index endpoint
        $latestWorkOrders = CorrectiveWorkOrderListResource::collection(
            (clone $baseQuery)
                ->with(['site', 'department', 'departmentCategory', 'building', 'floor', 'unit', 'reportedBy', 'assignedTo', 'systemLogs.actor.roles'])
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
        );

        // Calculate statistics on the full (filtered) dataset
        $total = (clone $baseQuery)->count();
        $submitted = (clone $baseQuery)->where('status', WorkOrderStatusEnum::SUBMITTED)->count();
        $assigned = (clone $baseQuery)->where('status', WorkOrderStatusEnum::ASSIGNED)->count();
        $inProgress = (clone $baseQuery)->where('status', WorkOrderStatusEnum::IN_PROGRESS)->count();
        $onHold = (clone $baseQuery)->where('status', WorkOrderStatusEnum::ON_HOLD)->count();
        $pendingReview = (clone $baseQuery)->where('status', WorkOrderStatusEnum::PENDING_REVIEW)->count();
        $closed = (clone $baseQuery)->where('status', WorkOrderStatusEnum::CLOSED)->count();
        $completed = (clone $baseQuery)->whereNotNull('completed_at')->count();
        $overdue = (clone $baseQuery)
            ->whereNull('completed_at')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('target_resolution_at')
            ->where('target_resolution_at', '<', now())
            ->count();

        return $this->responseWithData([
            'total' => $total,
            'submitted' => $submitted,
            'assigned' => $assigned,
            'in_progress' => $inProgress,
            'on_hold' => $onHold,
            'pending_review' => $pendingReview,
            'closed' => $closed,
            'completed' => $completed,
            'overdue' => $overdue,
            'latest_work_orders' => $latestWorkOrders,
        ]);
    }

    /**
     * List technicians for a specific corrective (assign screen).
     * GET /corrective-work-orders/{id}/technicians
     *
     * site_id is optional. The work order site is used when it is omitted.
     * A passed site_id is accepted only when the account can access that site,
     * and it must be the work order's site.
     *
     * Query: page (default 1), per_page (default 10, max 100), department_id, site_id.
     */
    public function techniciansForWorkOrder(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $workOrder = WorkOrder::query()->find((int) $id);
        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $siteIds = AssignableTechnicianList::resolveSiteIds($request, $user, $workOrder);

        return $this->responseData(AssignableTechnicianList::paginatedPayload(
            $request,
            $user,
            $siteIds,
            CorrectiveAssignableTechnicians::departmentIdsForWorkOrder($workOrder)
        ));
    }

    /**
     * List technicians with corrective work order statistics for assignment UI.
     *
     * Only active technicians are returned.
     * Admin + Supervisor: own department(s) only.
     * When work_order_id is set (assign screen): also limited to that WO's department.
     *
     * Query parameters:
     * - site_id (optional). Omitted: work order site, otherwise the sites this account can access. Super admin with no site context sees every site.
     * - department_id (optional further narrow)
     * - work_order_id (assign page)
     * - page (default 1), per_page (default 10, max 100)
     */
    public function technicians(Request $request): JsonResponse
    {
        $user = $request->user();
        $workOrder = null;
        $forcedDepartmentIds = [];

        if ($request->filled('work_order_id')) {
            $workOrder = WorkOrder::query()->find((int) $request->input('work_order_id'));
            if (! $workOrder) {
                return $this->showMessage('Corrective work order not found', 404);
            }

            $this->authorizeSiteAccessFor($workOrder);
            $this->authorizeDepartmentAccessFor($workOrder);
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
     * Create a spare parts request for a corrective work order.
     * POST /api/v1/corrective-work-orders/{id}/spare-parts-requests
     */
    public function createSparePartsRequest(StoreSparePartsRequestRequest $request, string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        try {
            $sparePartsRequest = $this->correctiveWorkOrderService->createSparePartsRequest(
                $workOrder,
                $request->validated()
            );

            return $this->responseResource(
                WorkOrderSparePartsRequestResource::make($sparePartsRequest->load('requestedByUser')),
                ['message' => 'Spare parts request created successfully']
            );
        } catch (\Exception $e) {
            return $this->showMessage(PublicErrorMessage::for($e, 'Could not create the spare parts request.'), 400);
        }
    }

    /**
     * Get all spare parts requests for a corrective work order.
     * GET /api/v1/corrective-work-orders/{id}/spare-parts-requests
     */
    public function getSparePartsRequests(string $id): JsonResponse
    {
        $workOrder = $this->correctiveWorkOrderService->findFirst(['id' => $id], null, true);

        if (! $workOrder) {
            return $this->showMessage('Corrective work order not found', 404);
        }

        /** @var WorkOrder $workOrder */
        $this->authorizeSiteAccessFor($workOrder);
        $this->authorizeDepartmentAccessFor($workOrder);

        $sparePartsRequests = $this->correctiveWorkOrderService->getSparePartsRequests($workOrder);

        return $this->responseResource(
            WorkOrderSparePartsRequestResource::collection($sparePartsRequests),
            ['message' => 'Spare parts requests retrieved successfully']
        );
    }

    /**
     * Open PPM work order: same condition as OpenPpmController (work_order_type PPM + ppm_plan_id set).
     */
    private function isOpenPpmWorkOrder(WorkOrder $workOrder): bool
    {
        return (int) $workOrder->work_order_type === WorkOrderTypeEnum::PPM
            && $workOrder->ppm_plan_id !== null;
    }

    private function authorizeDepartmentAccessFor(WorkOrder $workOrder): void
    {
        $user = request()->user();
        if (! $user || CorrectiveWorkOrderDepartmentScope::canAccess($user, $workOrder)) {
            return;
        }

        abort(403, 'You do not have access to this corrective work order.');
    }

    /**
     * Apply optional department_id list filter. Admin/Supervisor may only filter
     * within their assigned departments.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\WorkOrder>  $query
     */
    private function applyDepartmentIdFilter($query, ?int $departmentId, User $user): void
    {
        if ($departmentId === null) {
            return;
        }

        $allowedDepartmentIds = $user->getAssignedDepartmentIds();
        if (
            CorrectiveWorkOrderDepartmentScope::mustScopeByDepartment($user)
            && ($allowedDepartmentIds === [] || ! in_array($departmentId, $allowedDepartmentIds, true))
        ) {
            $query->whereRaw('0 = 1');

            return;
        }

        if ($allowedDepartmentIds !== [] && ! in_array($departmentId, $allowedDepartmentIds, true)) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where('department_id', $departmentId);
    }
}
