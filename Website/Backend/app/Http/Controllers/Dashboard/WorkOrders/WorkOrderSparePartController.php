<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkOrders\StoreWorkOrderSparePartRequest;
use App\Http\Requests\Dashboard\WorkOrders\UpdateWorkOrderSparePartRequest;
use App\Http\Resources\Dashboard\WorkOrderSparePartResource;
use App\Models\WorkOrderSparePart;
use App\Services\WorkOrderService;
use App\Support\WorkOrderExecution;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;

class WorkOrderSparePartController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct(
        private WorkOrderService $workOrderService,
    ) {
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_VIEW)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::WORK_ORDERS_EXECUTE)->only(['store', 'update', 'destroy']);
    }

    /**
     * GET /api/v1/work-orders/{work_order}/spare-parts
     */
    public function index(string $work_order): JsonResponse
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $work_order], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);

        $parts = WorkOrderSparePart::query()
            ->where('work_order_id', $workOrder->id)
            ->with('asset')
            ->orderBy('id')
            ->get();

        return $this->responseResource(
            WorkOrderSparePartResource::collection($parts),
            ['message' => 'Spare parts retrieved successfully']
        );
    }

    /**
     * POST /api/v1/work-orders/{work_order}/spare-parts
     *
     * `asset_id` is taken from the work order automatically.
     */
    public function store(StoreWorkOrderSparePartRequest $request, string $work_order): JsonResponse
    {
        $workOrder = $this->workOrderService->findFirst(['id' => $work_order], null, true);

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $data = $request->validated();
        $data['work_order_id'] = $workOrder->id;
        $data['asset_id'] = $workOrder->asset_id;

        $part = WorkOrderSparePart::create($data);

        return $this->responseResource(
            WorkOrderSparePartResource::make($part->load('asset')),
            ['message' => 'Spare part added successfully'],
            201
        );
    }

    /**
     * PATCH /api/v1/spare-parts/{work_order_spare_part}
     */
    public function update(UpdateWorkOrderSparePartRequest $request, WorkOrderSparePart $work_order_spare_part): JsonResponse
    {
        $work_order_spare_part->loadMissing('workOrder');
        $workOrder = $work_order_spare_part->workOrder;

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $data = $request->validated();
        $data['asset_id'] = $workOrder->asset_id;

        $work_order_spare_part->update($data);

        return $this->responseResource(
            WorkOrderSparePartResource::make($work_order_spare_part->fresh()->load('asset')),
            ['message' => 'Spare part updated successfully']
        );
    }

    /**
     * DELETE /api/v1/spare-parts/{work_order_spare_part}
     */
    public function destroy(WorkOrderSparePart $work_order_spare_part): JsonResponse
    {
        $work_order_spare_part->loadMissing('workOrder');
        $workOrder = $work_order_spare_part->workOrder;

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        $work_order_spare_part->delete();

        return $this->showMessage('Spare part removed successfully');
    }
}
