<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkOrders\StoreWorkOrderPartRequest;
use App\Http\Resources\Dashboard\WorkOrderPartResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\Industrial\WorkOrderPartService;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Spare parts on a work order, corrective or PPM (CC-46).
 *
 *   GET  /work-orders/{id}/parts                 the parts, newest first
 *   POST /work-orders/{id}/parts                 request a part, or record one already fitted ("used": true)
 *   POST /work-order-parts/{id}/approve|reject|issue|use|cancel
 *
 * Request, use and cancel need work_orders.execute; the rest needs work_order_parts.approve.
 */
class WorkOrderPartController extends Controller
{
    use AuthorizesSiteAccess;

    private const WITH = ['asset', 'workOrder', 'requestedByUser', 'approvedByUser', 'issuedByUser', 'usedByUser'];

    public function __construct(private WorkOrderPartService $service)
    {
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_VIEW.'|'.PermissionEnum::CORRECTIVE_VIEW_DETAILS)->only('index');
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EXECUTE)->only(['store', 'use', 'cancel']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDER_PARTS_APPROVE)->only(['approve', 'reject', 'issue']);
    }

    public function index(Request $request, string $workOrderId): JsonResponse
    {
        $workOrder = $this->workOrder($request, $workOrderId);
        $needed = (int) $workOrder->work_order_type === WorkOrderTypeEnum::CORRECTIVE
            ? PermissionEnum::CORRECTIVE_VIEW_DETAILS
            : PermissionEnum::WORK_ORDERS_VIEW;
        if (! $request->user()->can($needed)) {
            abort(403, 'You do not have permission to view this work order.');
        }

        $parts = WorkOrderPart::query()
            ->where('work_order_id', $workOrder->id)
            ->with(self::WITH)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'message' => 'Spare parts retrieved successfully',
            'data' => WorkOrderPartResource::collection($parts),
        ]);
    }

    public function store(StoreWorkOrderPartRequest $request, string $workOrderId): JsonResponse
    {
        $workOrder = $this->workOrder($request, $workOrderId);
        $data = $request->validated();

        $part = $this->service->add($workOrder, $request->user(), $data, (bool) ($data['used'] ?? false));

        return $this->answer($part, 'Spare part added', 201);
    }

    public function approve(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        return $this->answer($this->service->approve($this->part($request, $id), $request->user(), $data['note'] ?? null), 'Spare part approved');
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:255']]);

        return $this->answer($this->service->reject($this->part($request, $id), $request->user(), $data['note']), 'Spare part rejected');
    }

    public function issue(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'po_number' => ['nullable', 'string', 'max:255'],
            'estimated_delivery' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->answer($this->service->issue($this->part($request, $id), $request->user(), $data), 'Spare part issued');
    }

    public function use(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['quantity_used' => ['nullable', 'numeric', 'gt:0']]);
        $quantity = isset($data['quantity_used']) ? (float) $data['quantity_used'] : null;

        return $this->answer($this->service->use($this->part($request, $id), $request->user(), $quantity), 'Spare part recorded as used');
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return $this->answer($this->service->cancel($this->part($request, $id), $request->user()), 'Spare part request cancelled');
    }

    private function workOrder(Request $request, string $id): WorkOrder
    {
        $workOrder = WorkOrder::query()->find($id);
        if (! $workOrder) {
            abort(404, 'Work order not found');
        }

        $this->authorizeSiteAccessFor($workOrder);

        return $workOrder;
    }

    private function part(Request $request, string $id): WorkOrderPart
    {
        $part = WorkOrderPart::query()->find($id);
        if (! $part) {
            abort(404, 'Spare part not found');
        }
        $part->setRelation('workOrder', $this->workOrder($request, (string) $part->work_order_id));

        return $part;
    }

    private function answer(WorkOrderPart $part, string $message, int $status = 200): JsonResponse
    {
        $part = WorkOrderPart::query()->with(self::WITH)->findOrFail($part->id);

        return response()->json(['message' => $message, 'data' => WorkOrderPartResource::make($part)], $status);
    }
}
