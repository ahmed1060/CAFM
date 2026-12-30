<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderPartStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\WorkOrders\StoreWorkOrderSparePartRequest;
use App\Http\Requests\Dashboard\WorkOrders\UpdateWorkOrderSparePartRequest;
use App\Http\Resources\Dashboard\WorkOrderSparePartResource;
use App\Models\WorkOrderPart;
use App\Services\WorkOrderService;
use App\Support\WorkOrderExecution;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;

/**
 * Parts fitted on a work order (the PPM screen). V7 S3: reads and writes work_order_parts rows whose
 * status is "used"; paths and answers are unchanged. The new endpoints are in WorkOrderPartController.
 */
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

        $parts = WorkOrderPart::query()
            ->where('work_order_id', $workOrder->id)
            ->where('status', WorkOrderPartStatusEnum::USED)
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
        app(\App\Services\Industrial\WorkOrderPartService::class)->assertNotIndustrial($workOrder);

        $data = $request->validated();
        $part = WorkOrderPart::create([
            'work_order_id' => $workOrder->id,
            'asset_id' => $workOrder->asset_id,
            'description' => $data['part_name'],
            'quantity' => $data['quantity'],
            'quantity_used' => $data['quantity'],
            'po_number' => $data['po_number'] ?? null,
            'status' => WorkOrderPartStatusEnum::USED,
            'used_by' => $request->user()->id,
            'used_at' => now(),
        ]);

        return $this->responseResource(
            WorkOrderSparePartResource::make($part->load('asset')),
            ['message' => 'Spare part added successfully'],
            201
        );
    }

    /**
     * PATCH /api/v1/spare-parts/{work_order_spare_part}
     */
    public function update(UpdateWorkOrderSparePartRequest $request, WorkOrderPart $work_order_spare_part): JsonResponse
    {
        $this->assertUsed($work_order_spare_part);
        $work_order_spare_part->loadMissing('workOrder');
        $workOrder = $work_order_spare_part->workOrder;

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        app(\App\Services\Industrial\WorkOrderPartService::class)->assertNotFromStock($work_order_spare_part);

        $data = $request->validated();
        $changes = ['asset_id' => $workOrder->asset_id];
        if (array_key_exists('part_name', $data)) {
            $changes['description'] = $data['part_name'];
        }
        if (array_key_exists('quantity', $data)) {
            $changes['quantity'] = $data['quantity'];
            $changes['quantity_used'] = $data['quantity'];
        }
        if (array_key_exists('po_number', $data)) {
            $changes['po_number'] = $data['po_number'];
        }

        $work_order_spare_part->update($changes);

        return $this->responseResource(
            WorkOrderSparePartResource::make($work_order_spare_part->fresh()->load('asset')),
            ['message' => 'Spare part updated successfully']
        );
    }

    /**
     * DELETE /api/v1/spare-parts/{work_order_spare_part}
     */
    public function destroy(WorkOrderPart $work_order_spare_part): JsonResponse
    {
        $this->assertUsed($work_order_spare_part);
        $work_order_spare_part->loadMissing('workOrder');
        $workOrder = $work_order_spare_part->workOrder;

        if (! $workOrder) {
            return $this->showMessage('Work order not found', 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        app(WorkOrderExecution::class)->authorize(request(), $workOrder);

        app(\App\Services\Industrial\WorkOrderPartService::class)->assertNotFromStock($work_order_spare_part);

        $work_order_spare_part->delete();

        return $this->showMessage('Spare part removed successfully');
    }

    /** Only parts recorded as used belong to this screen; requests go through their own steps. */
    private function assertUsed(WorkOrderPart $part): void
    {
        if ((int) $part->status !== WorkOrderPartStatusEnum::USED) {
            abort(404, 'Spare part not found');
        }
    }
}
