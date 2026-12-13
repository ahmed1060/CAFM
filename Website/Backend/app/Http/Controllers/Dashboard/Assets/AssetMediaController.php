<?php

namespace App\Http\Controllers\Dashboard\Assets;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Assets\StoreAssetMediaBulkRequest;
use App\Http\Requests\Dashboard\Assets\StoreAssetMediaForAssetRequest;
use App\Http\Requests\Dashboard\Assets\StoreAssetMediaRequest;
use App\Http\Requests\Dashboard\Assets\UpdateAssetMediaRequest;
use App\Http\Resources\Dashboard\AssetMediaResource;
use App\Models\Asset;
use App\Services\AssetMediaService;
use App\Traits\HandlesSiteScoping;
use Illuminate\Support\Facades\Auth;

class AssetMediaController extends Controller
{
    use HandlesSiteScoping;

    /**
     * Asset media controller constructor.
     *
     * @param  \App\Services\AssetMediaService $assetMediaService
     */
    public function __construct(
        private AssetMediaService $assetMediaService
    ) {
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_LIST)->only('index');
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_DETAILS)->only('show');
        $this->middleware('permission:'.PermissionEnum::ASSETS_EDIT)->except(['index', 'show']);
    }

    /**
     * Display a listing of asset media.
     */
    public function index()
    {
        $media = $this->assetMediaService->list(
            withRelations: ['asset', 'uploader'],
            orderBy: 'created_at',
            orderType: 'desc',
            callback: $this->getSiteScopeCallback('asset')
        );

        return AssetMediaResource::collection($media);
    }

    /**
     * Store a newly created asset media record.
     */
    public function store(StoreAssetMediaRequest $request)
    {
        $data = $request->validated();
        $this->authorizeSiteAccessFor(Asset::query()->findOrFail($data['asset_id']));
        $data['uploaded_by'] = Auth::id();
        $data['uploaded_at'] ??= now();

        $media = $this->assetMediaService->create($data);

        return $this->responseResource(
            AssetMediaResource::make($media),
            ['message' => 'Asset media created successfully'],
            201
        );
    }

    /**
     * Store multiple asset media records.
     */
    public function storeBulk(StoreAssetMediaBulkRequest $request)
    {
        $items = $request->validated()['media'];
        $assets = Asset::query()->findMany(array_unique(array_column($items, 'asset_id')));
        abort_unless($assets->count() === count(array_unique(array_column($items, 'asset_id'))), 404);
        foreach ($assets as $asset) {
            $this->authorizeSiteAccessFor($asset);
        }

        $created = [];
        foreach ($items as $item) {
            $item['uploaded_by'] = Auth::id();
            $item['uploaded_at'] ??= now();
            $created[] = $this->assetMediaService->create($item);
        }

        return $this->responseResource(
            AssetMediaResource::collection($created),
            ['message' => 'Asset media created successfully'],
            201
        );
    }

    /**
     * Store multiple asset media records for a single asset.
     */
    public function storeForAsset(StoreAssetMediaForAssetRequest $request, int $assetId)
    {
        $this->authorizeSiteAccessFor(Asset::query()->findOrFail($assetId));
        $created = [];

        foreach ($request->validated()['media'] as $item) {
            $item['asset_id'] = $assetId;
            $item['uploaded_by'] = Auth::id();
            $item['uploaded_at'] ??= now();
            $created[] = $this->assetMediaService->create($item);
        }

        return $this->responseResource(
            AssetMediaResource::collection($created),
            ['message' => 'Asset media created successfully'],
            201
        );
    }

    /**
     * Display the specified asset media.
     */
    public function show(string $id)
    {
        $media = $this->assetMediaService->findFirst(['id' => $id], null, true);

        if (! $media) {
            return $this->showMessage('Asset media not found', 404);
        }

        $this->authorizeSiteAccessFor($media->asset);

        $this->assetMediaService->loadRelations($media, ['asset', 'uploader']);

        return AssetMediaResource::make($media);
    }

    /**
     * Update the specified asset media.
     */
    public function update(UpdateAssetMediaRequest $request, string $id)
    {
        $media = $this->assetMediaService->findFirst(['id' => $id], null, true);

        if (! $media) {
            return $this->showMessage('Asset media not found', 404);
        }

        $this->authorizeSiteAccessFor($media->asset);

        $data = $request->validated();
        if (isset($data['asset_id'])) {
            $this->authorizeSiteAccessFor(Asset::query()->findOrFail($data['asset_id']));
        }

        $media = $this->assetMediaService->update($media, $data);

        return $this->responseResource(
            AssetMediaResource::make($media),
            ['message' => 'Asset media updated successfully']
        );
    }

    /**
     * Remove the specified asset media.
     */
    public function destroy(string $id)
    {
        $media = $this->assetMediaService->findFirst(['id' => $id], null, true);

        if (! $media) {
            return $this->showMessage('Asset media not found', 404);
        }

        $this->authorizeSiteAccessFor($media->asset);

        $this->assetMediaService->delete($media);

        return $this->showMessage('Asset media deleted successfully');
    }
}
