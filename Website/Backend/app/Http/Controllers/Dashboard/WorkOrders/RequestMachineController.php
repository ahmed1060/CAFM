<?php

namespace App\Http\Controllers\Dashboard\WorkOrders;

use App\Enums\PermissionEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\WorkOrder;
use App\Services\CorrectiveWorkOrderService;
use App\Services\Industrial\MachineOnRequestGuard;
use App\Services\Industrial\SiteDomainGuard;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * V7 / CAFM Industrial, S2 (fix plan 2.C step 2d, decision M1): staff correct the machine on a
 * request at any time before it is closed (the general edit is allowed only before assignment).
 * Every change is written to the system log by the service's update.
 *
 * PUT /corrective-work-orders/{id}/machine   { "asset_id": 12 | null }
 */
class RequestMachineController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct(
        private CorrectiveWorkOrderService $service,
        private MachineOnRequestGuard $guard
    ) {
        $this->middleware('permission:'.PermissionEnum::CORRECTIVE_EDIT);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'asset_id' => ['present', 'nullable', 'integer'],
        ]);

        $workOrder = WorkOrder::query()
            ->where('work_order_type', WorkOrderTypeEnum::CORRECTIVE)
            ->find($id);
        if (! $workOrder) {
            return response()->json(['message' => 'Corrective work order not found'], 404);
        }

        $this->authorizeSiteAccessFor($workOrder);
        if (! CorrectiveWorkOrderDepartmentScope::canAccess($request->user(), $workOrder)) {
            abort(403, 'You do not have access to this corrective work order.');
        }

        if ((int) $workOrder->status === WorkOrderStatusEnum::CLOSED) {
            return response()->json(['message' => 'A closed request keeps its machine.'], 422);
        }

        $this->guard->assertAtSite($data['asset_id'], (int) $workOrder->site_id);
        // IC-11: if a client role is ever given this permission, it still picks only an Industrial machine.
        $this->guard->assertClientMayPick($data['asset_id'], $request->user());

        // Decision M2: on a scan-only site a staff correction picked from the list needs a note.
        $change = [
            'asset_id' => $data['asset_id'],
            'site_id' => $workOrder->site_id,
            'department_id' => $workOrder->department_id, // merge #14: Hard = the department's class
        ];
        $this->guard->applyScanRule($change, $request->user(), $request->input('scan_token'), $request->input('machine_note'));
        // Owner decision #11 (Dec 22): the machine sets the request's domain.
        app(SiteDomainGuard::class)->applyToRequest($change, $workOrder->request_domain);

        $workOrder = $this->service->update($workOrder, [
            'asset_id' => $change['asset_id'],
            'request_domain' => $change['request_domain'],
            'machine_source' => $change['machine_source'],
            'machine_note' => $change['machine_note'],
        ]);

        return response()->json([
            'message' => 'Machine updated',
            'data' => ['id' => $workOrder->id, 'asset_id' => $workOrder->asset_id],
        ]);
    }
}
