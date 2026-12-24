<?php

namespace App\Http\Controllers\Dashboard\Assets;

use App\Enums\AssetCategoryLevelEnum;
use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\AssetCategories\StoreAssetCategoryRequest;
use App\Http\Requests\Dashboard\AssetCategories\UpdateAssetCategoryRequest;
use App\Http\Resources\Dashboard\AssetCategoryResource;
use App\Models\AssetCategory;
use App\Services\AssetCategoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssetCategoryController extends Controller
{
    /**
     * Asset category controller constructor.
     *
     * @param  \App\Services\AssetCategoryService $assetCategoryService
     */
    public function __construct(
        private AssetCategoryService $assetCategoryService
    ) {
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_LIST)->only('index');
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_DETAILS)->only('show');
        $this->middleware('role:'.UserRoleEnum::SUPER_ADMIN)->except(['index', 'show']);
    }

    /**
     * List categories with optional filters.
     *
     * Query params:
     * - level: category | sub_category | type
     * - parent_id: filter children of specific parent
     * - site_ids[]: only the categories used at every one of these sites (CC-27)
     */
    public function index(Request $request)
    {
        $scope = $request->validate([
            'site_ids' => ['sometimes', 'array'],
            'site_ids.*' => ['integer'],
        ]);
        $siteIds = array_values(array_unique(array_map('intval', $scope['site_ids'] ?? [])));
        foreach ($siteIds as $siteId) {
            Gate::authorize('access-site', $siteId);
        }

        $levelParam = $request->query('level');
        $parentId = $request->query('parent_id');

        $query = AssetCategory::query();
        $withCount = [
            // Number of direct sub categories (level 2) under this category
            'children as sub_categories_count' => fn ($q) => $q->where('level', AssetCategoryLevelEnum::SUB_CATEGORY),
            // Number of direct types (level 3) under this sub category
             'children as types_count' => fn ($q) => $q->where('level', AssetCategoryLevelEnum::TYPE),
        ];

        // Map level query param to enum (supports numeric or string values)
        $level = null;
        if ($levelParam !== null && $levelParam !== '') {
            if (is_numeric($levelParam)) {
                $level = (int) $levelParam;
            } else {
                $map = [
                    'category' => AssetCategoryLevelEnum::CATEGORY,
                    'sub_category' => AssetCategoryLevelEnum::SUB_CATEGORY,
                    'type' => AssetCategoryLevelEnum::TYPE,
                ];
                $level = $map[strtolower((string) $levelParam)] ?? null;
            }
        }

        if ($level !== null) {
            $query->where('level', $level);
        }

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        } elseif ($level === AssetCategoryLevelEnum::CATEGORY) {
            // For top-level categories, ensure parent_id is null
            $query->whereNull('parent_id');
        }

        if ($siteIds !== []) {
            $query->offeredAt($siteIds);
        }

        $categories = $query
            ->withCount($withCount)
            ->orderBy('created_at', 'asc')
            ->get();

        return AssetCategoryResource::collection($categories);
    }

    /**
     * Store a new category/subcategory/type.
     */
    public function store(StoreAssetCategoryRequest $request)
    {
        $data = $request->validated();

        $category = $this->assetCategoryService->create($data);

        return $this->responseResource(
            AssetCategoryResource::make($category),
            ['message' => 'Asset category created successfully'],
            201
        );
    }

    /**
     * Display a single asset category.
     */
    public function show(string $id)
    {
        $category = $this->assetCategoryService->findFirst(['id' => $id], null, true);

        if (! $category) {
            return $this->showMessage('Asset category not found', 404);
        }

        return AssetCategoryResource::make($category);
    }

    /**
     * Update the specified asset category.
     */
    public function update(UpdateAssetCategoryRequest $request, string $id)
    {
        $category = $this->assetCategoryService->findFirst(['id' => $id], null, true);

        if (! $category) {
            return $this->showMessage('Asset category not found', 404);
        }

        $category = $this->assetCategoryService->update($category, $request->validated());

        return $this->responseResource(
            AssetCategoryResource::make($category),
            ['message' => 'Asset category updated successfully']
        );
    }

    /**
     * Remove the specified asset category.
     */
    public function destroy(string $id)
    {
        $category = $this->assetCategoryService->findFirst(['id' => $id], null, true);

        if (! $category) {
            return $this->showMessage('Asset category not found', 404);
        }

        $this->assetCategoryService->delete($category);

        return $this->showMessage('Asset category deleted successfully');
    }
}
