<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Site;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * P1-31 (D1): which of the company's departments a site offers. New requests and SLAs at the
 * site can only use these. Every department is offered by default.
 */
class SiteDepartmentController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct()
    {
        $this->middleware('permission:'.PermissionEnum::SITES_VIEW_DETAILS)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT)->only(['update']);
    }

    /**
     * The company's departments, each marked offered or not at this site.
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
     * Set the departments the site offers: `department_ids` replaces the list.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $site = Site::query()->find($id);
        if (! $site) {
            return $this->showMessage(__('messages.site.not_found'), 404);
        }
        $this->authorizeSiteAccessFor($site);

        $data = $request->validate([
            'department_ids' => ['present', 'array'],
            'department_ids.*' => ['integer', 'distinct'],
        ]);

        $ids = array_map('intval', $data['department_ids']);
        $valid = Department::query()->where('company_id', $site->company_id)->whereIn('id', $ids)->pluck('id')->map(fn ($v) => (int) $v)->all();
        $foreign = array_values(array_diff($ids, $valid));
        if ($foreign !== []) {
            return response()->json([
                'message' => 'Choose departments of the site\'s company only.',
                'errors' => ['department_ids' => ['Choose departments of the site\'s company only.']],
            ], 422);
        }

        $site->departments()->sync($valid);

        return response()->json([
            'message' => 'Site departments updated successfully',
            'data' => $this->offerings($site),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function offerings(Site $site): array
    {
        $offered = $site->departments()->pluck('departments.id')->map(fn ($v) => (int) $v)->all();

        return Department::query()
            ->where('company_id', $site->company_id)
            ->orderBy('id')
            ->get(['id', 'name', 'code', 'active'])
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->getTranslations('name'),
                'code' => $department->code,
                'active' => $department->active,
                'offered' => in_array((int) $department->id, $offered, true),
            ])->values()->all();
    }
}
