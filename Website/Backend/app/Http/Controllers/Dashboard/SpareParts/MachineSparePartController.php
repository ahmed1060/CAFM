<?php

namespace App\Http\Controllers\Dashboard\SpareParts;

use App\Enums\AssetDomainEnum;
use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\SpareParts\StoreMachineSparePartRequest;
use App\Http\Requests\Dashboard\SpareParts\UpdateMachineSparePartRequest;
use App\Http\Resources\Dashboard\AssetSparePartResource;
use App\Models\Asset;
use App\Models\AssetSparePart;
use App\Services\Industrial\SparePartCatalogService;
use App\Services\Industrial\StockService;
use App\Support\PageMeta;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * V7 parts catalog (owner, Dec 23): the parts list under an Industrial machine.
 *
 *   GET    /assets/{id}/spare-parts           the machine's list, with its units and components (assets.view_details)
 *   POST   /assets/{id}/spare-parts           the form under the machine (spare_parts.manage)
 *   PATCH  /asset-spare-parts/{id}            change a row (spare_parts.manage)
 *   DELETE /asset-spare-parts/{id}            take a row off the list (spare_parts.manage and spare_parts.delete)
 */
class MachineSparePartController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct(private SparePartCatalogService $catalog, private StockService $stock)
    {
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_DETAILS)->only('index');
        $this->middleware('permission:'.PermissionEnum::SPARE_PARTS_MANAGE)->only(['store', 'update', 'destroy']);
        $this->middleware('permission:'.PermissionEnum::SPARE_PARTS_DELETE)->only('destroy');
    }

    public function index(Request $request, string $assetId): JsonResponse
    {
        $asset = $this->asset($assetId);
        $industrial = (int) $asset->asset_domain === AssetDomainEnum::INDUSTRIAL;
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $page = $industrial ? $this->catalog->pageFor($asset, $filters['search'] ?? null, (int) ($filters['per_page'] ?? 25)) : null;

        $pages = $page ? PageMeta::of($page) : PageMeta::empty();

        return response()->json([
            'message' => 'Spare parts list retrieved successfully',
            'data' => $page ? AssetSparePartResource::collection($page->getCollection()) : [],
            'pagination' => $pages,
            'meta' => [
                ...$pages,
                'industrial' => $industrial,
                'can_manage' => $industrial && $request->user()->can(PermissionEnum::SPARE_PARTS_MANAGE),
                'can_delete' => $industrial
                    && $request->user()->can(PermissionEnum::SPARE_PARTS_MANAGE)
                    && $request->user()->can(PermissionEnum::SPARE_PARTS_DELETE),
                'can_count' => $industrial && $request->user()->can(PermissionEnum::WAREHOUSE_COUNT),
            ],
        ]);
    }

    public function store(StoreMachineSparePartRequest $request, string $assetId): JsonResponse
    {
        $machine = $this->asset($assetId);
        $target = $machine;
        $targetId = $request->validated('asset_id');
        if ($targetId !== null && (int) $targetId !== (int) $machine->id) {
            if (! in_array((int) $targetId, $this->catalog->assetIdsUnder($machine), true)) {
                throw ValidationException::withMessages(['asset_id' => 'Pick the machine or one of its units or components.']);
            }
            $target = Asset::query()->findOrFail((int) $targetId);
        }

        $place = $this->catalog->addToMachine($target, $request->validated(), $request->user());

        return $this->answer($place, $machine, 'Spare part added to the machine', 201);
    }

    public function update(UpdateMachineSparePartRequest $request, string $id): JsonResponse
    {
        $place = $this->place($id);
        $place = $this->catalog->updatePlace($place, $request->validated(), $request->user());

        return $this->answer($place, $place->asset, 'Spare part updated');
    }

    public function destroy(string $id): JsonResponse
    {
        $this->catalog->removePlace($this->place($id));

        return response()->json(['message' => 'Spare part taken off the machine\'s list']);
    }

    private function asset(string $id): Asset
    {
        $asset = Asset::query()->find($id);
        abort_if(! $asset, 404, 'Asset not found');
        $this->authorizeSiteAccessFor($asset);

        return $asset;
    }

    private function place(string $id): AssetSparePart
    {
        $place = AssetSparePart::query()->with('asset')->find($id);
        abort_if(! $place, 404, 'Spare part not found on any machine');
        $this->authorizeSiteAccessFor($place->asset);

        return $place;
    }

    private function answer(AssetSparePart $place, Asset $machine, string $message, int $status = 200): JsonResponse
    {
        $place->load([
            'asset:id,name,serial_number,industrial_level,site_id',
            'sparePart.stocks' => fn ($q) => $q->where('site_id', $machine->site_id),
            'sparePart.supplierLinks.supplier:id,name',
        ]);

        $this->stock->loadReserved([$place->sparePart], (int) $machine->site_id);

        return response()->json(['message' => $message, 'data' => AssetSparePartResource::make($place)], $status);
    }
}
