<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkOrders\StoreWorkOrderPartRequest;
use App\Http\Resources\Dashboard\AssetSparePartResource;
use App\Http\Resources\Dashboard\WorkOrderPartResource;
use App\Models\WorkOrder;
use App\Models\WorkOrderPart;
use App\Services\Industrial\StockService;
use App\Services\Industrial\StoreKeepers;
use App\Services\Industrial\WorkOrderPartService;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Support\PageMeta;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * V7 / CAFM Industrial, S3 (fix plan 2.D): spare parts on a work order, corrective or PPM.
 *
 *   GET  /work-orders/{id}/parts                 the parts, newest first
 *   POST /work-orders/{id}/parts                 request a part, or record one already fitted ("used": true)
 *   GET  /work-orders/{id}/part-options          Industrial: the machine's parts list to pick from
 *   POST /work-order-parts/{id}/approve|reject|issue|use|cancel
 *
 * Request, use and cancel need work_orders.execute (P1-18; merge #16).
 */
class WorkOrderPartController extends Controller
{
    use AuthorizesSiteAccess;

    private const WITH = ['asset', 'workOrder.assignment', 'requestedByUser', 'approvedByUser', 'issuedByUser', 'usedByUser', 'returnedByUser'];

    public function __construct(private WorkOrderPartService $service, private StockService $stock, private StoreKeepers $keepers)
    {
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_VIEW.'|'.PermissionEnum::CORRECTIVE_VIEW_DETAILS)->only('index');
        // Merge #16 (owner, Dec 22): P1-18 is in, so adding, using and cancelling parts needs execute.
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EXECUTE)->only(['store', 'options', 'use', 'cancel']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDER_PARTS_APPROVE)->only(['approve', 'reject']);
        // Which of the two it is depends on the site: StoreKeepers, asked by the service.
        $this->middleware('permission:'.PermissionEnum::WAREHOUSE_MOVE.'|'.PermissionEnum::WORK_ORDER_PARTS_APPROVE)->only(['issue', 'giveBack']);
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
            ->withStockUse()
            ->orderByDesc('id')
            ->get();
        $this->stock->loadForSite($parts->toBase(), (int) $workOrder->site_id);
        $this->keepers->mark($parts, $request->user());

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

    /** Industrial: the parts that may be put on this work order (an empty list for Facility). */
    public function options(Request $request, string $workOrderId): JsonResponse
    {
        $workOrder = $this->workOrder($request, $workOrderId);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $page = $this->service->optionsFor($workOrder, $filters['search'] ?? null, (int) ($filters['per_page'] ?? 25));

        $pages = $page ? PageMeta::of($page) : PageMeta::empty();

        return response()->json([
            'message' => 'Spare part options retrieved successfully',
            'data' => $page ? AssetSparePartResource::collection($page->getCollection()) : [],
            'pagination' => $pages,
            'meta' => [
                ...$pages,
                'industrial' => $this->service->isIndustrial($workOrder),
                'has_machine' => $workOrder->asset_id !== null,
            ],
        ]);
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

    /** Parts issued from the stock and not used are back on the shelf. Nothing sent = all of them. */
    public function giveBack(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(['quantity' => ['nullable', 'numeric', 'min:0']]);
        $quantity = isset($data['quantity']) ? (float) $data['quantity'] : null;

        return $this->answer($this->service->giveBack($this->part($request, $id), $request->user(), $quantity), 'Spare part returned to the stock');
    }

    private function workOrder(Request $request, string $id): WorkOrder
    {
        $workOrder = WorkOrder::query()->find($id);
        if (! $workOrder) {
            abort(404, 'Work order not found');
        }

        $this->authorizeSiteAccessFor($workOrder);
        if ((int) $workOrder->work_order_type === WorkOrderTypeEnum::CORRECTIVE
            && ! CorrectiveWorkOrderDepartmentScope::canAccess($request->user(), $workOrder)) {
            abort(403, 'You do not have access to this work order.');
        }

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
        $part = WorkOrderPart::query()->with(self::WITH)->withStockUse()->findOrFail($part->id);
        $this->stock->loadForSite(collect([$part]), (int) $part->workOrder->site_id);
        $this->keepers->mark([$part], request()->user());

        return response()->json(['message' => $message, 'data' => WorkOrderPartResource::make($part)], $status);
    }
}
