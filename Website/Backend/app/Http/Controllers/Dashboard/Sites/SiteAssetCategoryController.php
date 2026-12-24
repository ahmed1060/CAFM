<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\AssetCategory;
use App\Models\Site;
use App\Support\SiteAssetCategories;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CC-27 (D19): which asset categories, sub categories and types a site uses. New assets,
 * checklists and work permits at the site can only use these. All are used by default.
 */
class SiteAssetCategoryController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct()
    {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_DETAILS)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->only(['update']);
    }

    /**
     * The whole tree as a flat list, each row marked used or not at this site.
     */
    public function index(string $id): JsonResponse
    {
        $site = Site::query()->find($id);
        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }
        $this->authorizeSiteAccessFor($site);

        return response()->json(['data' => $this->offerings($site)]);
    }

    /**
     * Set the categories the site uses: `asset_category_ids` replaces the list.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $site = Site::query()->find($id);
        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }
        $this->authorizeSiteAccessFor($site);

        $data = $request->validate([
            'asset_category_ids' => ['present', 'array'],
            'asset_category_ids.*' => ['integer', 'distinct'],
        ]);

        $ids = array_map('intval', $data['asset_category_ids']);
        if (AssetCategory::query()->whereKey($ids)->count() !== count($ids)) {
            $message = 'One of the chosen categories no longer exists. Refresh the page and try again.';

            return response()->json(['message' => $message, 'errors' => ['asset_category_ids' => [$message]]], 422);
        }

        SiteAssetCategories::replace((int) $site->id, $ids);

        return response()->json([
            'message' => 'Site asset categories updated successfully',
            'data' => $this->offerings($site),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function offerings(Site $site): array
    {
        $offered = $site->assetCategories()->pluck('asset_categories.id')->flip();

        return AssetCategory::query()
            ->orderBy('level')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'level', 'name', 'code'])
            ->map(fn (AssetCategory $category): array => [
                'id' => $category->id,
                'parent_id' => $category->parent_id,
                'level' => $category->level,
                'name' => $category->getTranslations('name'),
                'code' => $category->code,
                'offered' => $offered->has($category->id),
            ])->values()->all();
    }
}
