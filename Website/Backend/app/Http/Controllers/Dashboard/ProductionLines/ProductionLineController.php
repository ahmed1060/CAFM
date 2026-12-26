<?php

namespace App\Http\Controllers\Dashboard\ProductionLines;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ProductionLines\StoreProductionLineRequest;
use App\Http\Requests\Dashboard\ProductionLines\UpdateProductionLineRequest;
use App\Http\Resources\Dashboard\ProductionLineResource;
use App\Models\ProductionLine;
use App\Traits\HandlesSiteScoping;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial (S1): production lines of a site.
 * Viewing needs assets.view_list, changes need assets.edit (no new permission).
 */
class ProductionLineController extends Controller
{
    use HandlesSiteScoping;

    public function __construct()
    {
        $this->middleware('current.site')->only(['index', 'store']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_LIST)->only(['index', 'show']);
        $this->middleware('permission:'.PermissionEnum::ASSETS_MANAGE_LINES)->only(['store', 'update', 'destroy']);
    }

    /**
     * Lines of the sites the user may see (optional ?site_id=), in their order, with machine counts.
     */
    public function index()
    {
        $query = ProductionLine::query()
            ->withCount('assets')
            ->orderBy('site_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        ($this->getSiteScopeCallback())($query);

        return ProductionLineResource::collection($query->get());
    }

    public function store(StoreProductionLineRequest $request)
    {
        $data = $request->validated();
        $this->setSiteIdForCreate($data);

        if (empty($data['site_id'])) {
            throw ValidationException::withMessages(['site_id' => 'Choose the site of the line.']);
        }
        $this->assertCodeFree($data['code'] ?? null, (int) $data['site_id']);

        $line = ProductionLine::query()->create($data);

        return $this->responseResource(
            ProductionLineResource::make($line),
            ['message' => 'Production line created successfully'],
            201
        );
    }

    public function show(string $id)
    {
        $line = ProductionLine::query()->withCount('assets')->find($id);
        if (! $line) {
            return $this->showMessage('Production line not found', 404);
        }
        $this->authorizeSiteAccessFor($line);

        return ProductionLineResource::make($line);
    }

    /**
     * Name, code and order only; a line doesn't move to another site.
     */
    public function update(UpdateProductionLineRequest $request, string $id)
    {
        $line = ProductionLine::query()->find($id);
        if (! $line) {
            return $this->showMessage('Production line not found', 404);
        }
        $this->authorizeSiteAccessFor($line);

        $data = $request->validated();
        if (array_key_exists('code', $data)) {
            $this->assertCodeFree($data['code'], (int) $line->site_id, (int) $line->id);
        }

        $line->update($data);

        return $this->responseResource(
            ProductionLineResource::make($line->fresh()),
            ['message' => 'Production line updated successfully']
        );
    }

    /**
     * A line that still has machines can't be deleted.
     */
    public function destroy(string $id)
    {
        $line = ProductionLine::query()->find($id);
        if (! $line) {
            return $this->showMessage('Production line not found', 404);
        }
        $this->authorizeSiteAccessFor($line);

        if ($line->assets()->exists()) {
            throw ValidationException::withMessages([
                'production_line' => 'This line still has machines. Move them to another line first.',
            ]);
        }

        $line->delete();

        return $this->showMessage('Production line deleted successfully');
    }

    private function assertCodeFree(?string $code, int $siteId, ?int $ignoreId = null): void
    {
        if ($code === null || $code === '') {
            return;
        }

        $taken = ProductionLine::query()
            ->where('site_id', $siteId)
            ->where('code', $code)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['code' => 'Another line on this site has this code.']);
        }
    }
}
