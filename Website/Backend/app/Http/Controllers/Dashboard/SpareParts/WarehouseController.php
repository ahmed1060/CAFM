<?php

namespace App\Http\Controllers\Dashboard\SpareParts;

use App\Enums\PermissionEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\WorkOrderPartStatusEnum as S;
use App\Enums\WorkOrderStatusEnum;
use App\Exports\ReorderListExport;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\WorkOrderPartResource;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\WorkOrderPart;
use App\Services\Industrial\ReorderList;
use App\Services\Industrial\StockService;
use App\Services\Industrial\StoreKeepers;
use App\Support\PageMeta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Warehouse, part 2 (step 5.1, docs/v7/WAREHOUSE-DESIGN.md): what the warehouse page needs beside
 * the stock itself (SparePartCatalogController). Reading needs warehouse.view.
 *
 *   GET /warehouse/sites     the user's sites that can hold a stock, for the page's site list
 *   GET /warehouse/requests  the site's work order parts waiting at the counter:
 *                            state=to_issue   approved and not handed out, first approved first
 *                            state=to_return  handed out and not used, or used in part
 *   GET /warehouse/reorder/export  the site's reorder list as an Excel file (the list itself: /parts-catalog?reorder=1)
 *
 * Handing out and taking back are the work order part's own steps: POST /work-order-parts/{id}/issue|return.
 */
class WarehouseController extends Controller
{
    private const WITH = [
        'asset', 'sparePart:id,maker', 'workOrder.assignedTo', 'workOrder.assignment.assignedToUser',
        'requestedByUser', 'approvedByUser', 'issuedByUser', 'usedByUser', 'returnedByUser',
    ];

    public function __construct(private StockService $stock, private StoreKeepers $keepers)
    {
        $this->middleware('permission:'.PermissionEnum::WAREHOUSE_VIEW);
    }

    public function sites(Request $request): JsonResponse
    {
        $allowed = $request->user()->getAllowedSiteIds();
        $sites = Site::query()
            ->when($allowed !== null, fn ($q) => $q->whereIn('id', $allowed))
            ->where('site_domain', '!=', SiteDomainEnum::FACILITY)
            ->orderBy('id')
            ->get(['id', 'name']);

        return response()->json([
            'message' => 'Sites retrieved successfully',
            'data' => $sites->map(fn (Site $site) => ['id' => $site->id, 'name' => $site->getTranslations('name')])->values(),
        ]);
    }

    public function requests(Request $request): JsonResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer'],
            'state' => ['required', 'in:to_issue,to_return'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $siteId = (int) $data['site_id'];
        Gate::authorize('access-site', $siteId);

        $query = WorkOrderPart::query()->whereNotNull('spare_part_id')->with(self::WITH)->withStockUse();
        if ($data['state'] === 'to_issue') {
            // A closed work order takes no more parts.
            $query->where('status', S::APPROVED)
                ->whereHas('workOrder', fn ($q) => $q->where('site_id', $siteId)->where('status', '!=', WorkOrderStatusEnum::CLOSED))
                ->orderBy('approved_at')->orderBy('id');
        } else {
            $query->waitingToReturn()
                ->whereHas('workOrder', fn ($q) => $q->where('site_id', $siteId))
                ->orderByDesc('issued_at')->orderByDesc('id');
        }

        $page = $query->paginate($data['per_page'] ?? 25);
        $parts = $page->getCollection();
        $this->stock->loadForSite($parts->toBase(), $siteId);
        $this->keepers->mark($parts, $request->user());

        return response()->json([
            'message' => 'Parts retrieved successfully',
            'data' => $parts->map(fn (WorkOrderPart $part) => $this->row($part, $request))->values(),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function exportReorder(Request $request, ReorderList $list, ReorderListExport $export): BinaryFileResponse
    {
        $siteId = (int) $request->validate(['site_id' => ['required', 'integer']])['site_id'];
        Gate::authorize('access-site', $siteId);

        $parts = $list->only(SparePart::query(), $siteId)
            ->with(['stocks' => fn ($q) => $q->where('site_id', $siteId), 'supplierLinks.supplier:id,name'])
            ->orderBy('part_number')
            ->get();
        $this->stock->loadReserved($parts, $siteId);

        return response()->download($export->build($parts), 'reorder_list_' . date('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * The part as the work order shows it, and what the counter needs to know: which work order,
     * and who comes to collect it.
     *
     * @return array<string, mixed>
     */
    private function row(WorkOrderPart $part, Request $request): array
    {
        $workOrder = $part->workOrder;
        $technician = $workOrder->assignedTo ?? $workOrder->assignment?->assignedToUser;

        return WorkOrderPartResource::make($part)->resolve($request) + [
            'maker' => $part->sparePart?->maker,
            'work_order' => [
                'id' => $workOrder->id,
                'wo_number' => $workOrder->wo_number,
                'work_order_type' => $workOrder->work_order_type,
                'status' => $workOrder->status,
                'assigned_to' => $technician ? ['id' => $technician->id, 'name' => $technician->full_name] : null,
            ],
        ];
    }
}
