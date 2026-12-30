<?php

namespace App\Http\Controllers\Dashboard\SpareParts;

use App\Enums\ImportBatchType;
use App\Enums\PermissionEnum;
use App\Exports\SparePartTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\SpareParts\ImportSparePartsRequest;
use App\Http\Requests\Dashboard\SpareParts\PartsFileSheetsRequest;
use App\Http\Requests\Dashboard\SpareParts\SaveSparePartSupplierRequest;
use App\Http\Resources\Dashboard\SparePartMovementResource;
use App\Imports\SparePartTemplateImport;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartMovement;
use App\Models\SparePartStock;
use App\Models\SparePartSupplier;
use App\Services\Industrial\ReorderList;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use App\Services\QueuedImportService;
use App\Support\PageMeta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * V7 parts catalog (owner, Dec 23). The catalog, its import and suppliers need spare_parts.manage; a
 * site's stock needs the warehouse permissions (step 5.1, part 2):
 *
 *   GET    /parts-catalog                       the company's catalog, with stock at a site (?site_id, ?search, ?below_min, ?reorder);
 *                                               also for warehouse.view
 *   PUT    /parts-catalog/{id}/stock            a count of the shelf at a site, min stock and location; empty means
 *                                               unknown (warehouse.count)
 *   POST   /parts-catalog/{id}/receive          new parts came in at a site (warehouse.move)
 *   GET    /parts-catalog/{id}/movements        every change of the stock at a site, newest first (warehouse.view)
 *   POST   /parts-catalog/{id}/suppliers        add or change a supplier of the part
 *   DELETE /parts-catalog/{id}/suppliers/{sid}  take a supplier off the part
 *   GET    /parts-catalog/template              the import template
 *   POST   /parts-catalog/import                the parts file for one site, queued
 *
 * (Not /spare-parts: that path is the older work-order spare parts.)
 */
class SparePartCatalogController extends Controller
{
    /**
     * How many machines a part is on. A part can sit in several places on one machine (two
     * assemblies, two positions), so this counts machines, not places.
     *
     * @return array<string, \Closure>
     */
    private static function machineCount(): array
    {
        return ['places as machines_count' => fn ($query) => $query->select(\Illuminate\Support\Facades\DB::raw('count(distinct asset_id)'))];
    }

    public function __construct(
        private SparePartCatalogService $catalog,
        private StockService $stock,
        private ReorderList $reorder,
        private QueuedImportService $queuedImportService,
    ) {
        $this->middleware('permission:'.PermissionEnum::SPARE_PARTS_MANAGE)->except(['index', 'stock', 'receive', 'movements']);
        $this->middleware('permission:'.PermissionEnum::SPARE_PARTS_DELETE)->only('removeSupplier');
        $this->middleware('permission:'.PermissionEnum::SPARE_PARTS_MANAGE.'|'.PermissionEnum::WAREHOUSE_VIEW)->only('index');
        $this->middleware('permission:'.PermissionEnum::WAREHOUSE_COUNT)->only('stock');
        $this->middleware('permission:'.PermissionEnum::WAREHOUSE_MOVE)->only('receive');
        $this->middleware('permission:'.PermissionEnum::WAREHOUSE_VIEW)->only('movements');
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'site_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'below_min' => ['sometimes', 'boolean'],
            'reorder' => ['sometimes', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $siteId = isset($data['site_id']) ? (int) $data['site_id'] : null;
        if ($siteId !== null) {
            Gate::authorize('access-site', $siteId);
        }

        $parts = SparePart::query()
            ->when(! $request->user()->isSuperAdmin(), fn (Builder $q) => $q->where('company_id', $this->companyId($request)))
            ->when($siteId !== null, fn (Builder $q) => $q->where('company_id', Site::query()->whereKey($siteId)->value('company_id')))
            ->when($data['search'] ?? null, function (Builder $q, string $search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(fn (Builder $w) => $w->where('part_number', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('maker', 'like', $like));
            })
            ->when($siteId !== null && ($data['below_min'] ?? false), fn (Builder $q) => $q->whereHas('stocks', fn (Builder $s) => $s
                ->where('site_id', $siteId)->whereNotNull('quantity_on_hand')->whereNotNull('min_stock')
                ->whereColumn('quantity_on_hand', '<', 'min_stock')))
            ->when($siteId !== null && ($data['reorder'] ?? false), fn (Builder $q) => $this->reorder->only($q, $siteId))
            ->with([
                'stocks' => fn ($q) => $siteId !== null ? $q->where('site_id', $siteId) : $q->whereRaw('1 = 0'),
                'supplierLinks.supplier:id,name',
            ])
            ->withCount(self::machineCount())
            ->orderBy('part_number')
            ->paginate($data['per_page'] ?? 25);
        if ($siteId !== null) {
            $this->stock->loadReserved($parts->getCollection(), $siteId);
        }

        return response()->json([
            'message' => 'Spare parts retrieved successfully',
            'data' => $parts->getCollection()->map(fn (SparePart $part) => $this->row($part))->values(),
            'pagination' => PageMeta::of($parts),
            'meta' => PageMeta::of($parts),
        ]);
    }

    public function stock(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer'],
            // Only what is sent is changed, so a new minimum never touches the number on hand.
            'quantity_on_hand' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999'],
            'min_stock' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999'],
            'location' => ['sometimes', 'nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $part = $this->part($request, $id);
        $siteId = $this->siteOf($part, $data['site_id']);
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '' && array_key_exists('quantity_on_hand', $data)) {
            $now = SparePartStock::query()->where(['spare_part_id' => $part->id, 'site_id' => $siteId])->value('quantity_on_hand');
            $counted = $data['quantity_on_hand'] === null ? null : round((float) $data['quantity_on_hand'], 2);
            if ($now !== null && $now !== $counted) {
                throw ValidationException::withMessages(['reason' => 'Say why the number changed. It is kept in the part\'s history.']);
            }
        }

        $this->catalog->saveStock($part, $siteId, $data, $request->user()->id, true, reason: $reason ?: null);

        return $this->stockAnswer($part, $siteId, 'Stock saved');
    }

    public function receive(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'reference' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $part = $this->part($request, $id);
        $siteId = $this->siteOf($part, $data['site_id']);
        $this->stock->receive($part, $siteId, (float) $data['quantity'], $data['reference'] ?? null, $data['reason'] ?? null, $request->user()->id);

        return $this->stockAnswer($part, $siteId, 'Parts received');
    }

    public function movements(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $part = $this->part($request, $id);
        $siteId = $this->siteOf($part, $data['site_id']);
        $page = SparePartMovement::query()
            ->where(['spare_part_id' => $part->id, 'site_id' => $siteId])
            ->with(['createdByUser', 'workOrderPart.workOrder:id,wo_number,work_order_type'])
            ->orderByDesc('id')
            ->paginate($data['per_page'] ?? 25);

        return response()->json([
            'message' => 'Stock history retrieved successfully',
            'data' => SparePartMovementResource::collection($page->getCollection()),
            'meta' => PageMeta::of($page),
        ]);
    }

    public function saveSupplier(SaveSparePartSupplierRequest $request, string $id): JsonResponse
    {
        $part = $this->part($request, $id);
        $data = $request->validated();
        $this->catalog->saveSupplier($part, $data['name'], $data);

        return response()->json(['message' => 'Supplier saved', 'data' => $this->row($part->load('supplierLinks.supplier:id,name')->loadCount(self::machineCount()))]);
    }

    public function removeSupplier(Request $request, string $id, string $supplierId): JsonResponse
    {
        $part = $this->part($request, $id);
        SparePartSupplier::query()->where(['spare_part_id' => $part->id, 'supplier_id' => (int) $supplierId])->delete();

        return response()->json(['message' => 'Supplier taken off the part']);
    }

    public function downloadTemplate(SparePartTemplateExport $export): BinaryFileResponse
    {
        return response()->download($export->build(), 'spare_parts_template_' . date('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function import(ImportSparePartsRequest $request): JsonResponse
    {
        $siteId = (int) $request->validated('site_id');
        Gate::authorize('access-site', $siteId);

        $batch = $this->queuedImportService->queue(
            $request->file('file'),
            ImportBatchType::SPARE_PARTS,
            [
                'site_id' => $siteId,
                'critical' => (bool) $request->validated('critical', false),
                'sheet' => SparePartTemplateImport::wantedSheet($request->validated()),
            ],
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => 'Import accepted',
            'data' => $this->queuedImportService->toAcceptedPayload($batch),
        ], 202);
    }

    /**
     * The file's sheets of parts (those with an Asset ID and a Part number column) and the one an
     * import reads when none is chosen, so the form can offer a choice. Reads only the first rows.
     */
    public function sheets(PartsFileSheetsRequest $request): JsonResponse
    {
        $path = (string) $request->file('file')->getRealPath();

        try {
            $sheets = SparePartTemplateImport::partsSheets($path);
            $default = SparePartTemplateImport::sheetFor($path)['name'];
        } catch (\Throwable) {
            abort(422, 'The file cannot be read as a workbook.');
        }

        return response()->json(['data' => [
            'sheets' => array_map(fn ($s) => ['name' => $s['name'], 'rows' => max(0, $s['totalRows'] - $s['headerRow'])], $sheets),
            'default' => $default,
        ]]);
    }

    /** The site, when the user may use it and it is in the part's company. */
    private function siteOf(SparePart $part, mixed $id): int
    {
        $siteId = (int) $id;
        Gate::authorize('access-site', $siteId);
        abort_if((int) Site::query()->whereKey($siteId)->value('company_id') !== (int) $part->company_id, 422, 'The site is not in the part\'s company.');

        return $siteId;
    }

    private function stockAnswer(SparePart $part, int $siteId, string $message): JsonResponse
    {
        $part->load([
            'stocks' => fn ($q) => $q->where('site_id', $siteId),
            'supplierLinks.supplier:id,name',
        ])->loadCount(self::machineCount());
        $this->stock->loadReserved([$part], $siteId);

        return response()->json(['message' => $message, 'data' => $this->row($part)]);
    }

    private function part(Request $request, string $id): SparePart
    {
        $part = SparePart::query()->find($id);
        abort_if(! $part, 404, 'Spare part not found');
        abort_if(! $request->user()->isSuperAdmin() && (int) $part->company_id !== $this->companyId($request), 403, 'This part is in another company\'s catalog.');

        return $part;
    }

    private function companyId(Request $request): int
    {
        $user = $request->user();

        return (int) ($user->company_id ?? $user->resolveCompanyIdFromContext());
    }

    /**
     * @return array<string, mixed>
     */
    private function row(SparePart $part): array
    {
        return [
            'id' => $part->id,
            'maker' => $part->maker,
            'part_number' => $part->part_number,
            'description' => $part->description,
            'description_original' => $part->description_original,
            'category' => $part->category,
            'spare_class' => $part->spare_class,
            'unit' => $part->unit,
            'machines_count' => (int) ($part->machines_count ?? 0),
            'stock' => StockService::present($part),
            'suppliers' => $part->relationLoaded('supplierLinks') ? $part->supplierLinks->map(fn ($link) => [
                'id' => $link->supplier_id,
                'name' => $link->supplier?->name,
                'supplier_part_number' => $link->supplier_part_number,
                'lead_time' => $link->lead_time,
                'is_preferred' => (bool) $link->is_preferred,
                'is_test_data' => (bool) $link->is_test_data,
            ])->values() : [],
        ];
    }
}
