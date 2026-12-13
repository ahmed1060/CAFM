<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\SystemLogService;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * V7 / CAFM Industrial, S2 part 3 (decision M2): a site's industrial settings, on their own
 * endpoint so the general site form is not touched.
 *
 * PUT /sites/{id}/industrial-settings   { "require_machine_scan": true }
 */
class SiteIndustrialSettingsController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct()
    {
        $this->middleware('permission:'.PermissionEnum::SITES_EDIT);
    }

    public function update(Request $request, string $id, SystemLogService $log): JsonResponse
    {
        $data = $request->validate([
            'require_machine_scan' => ['required', 'boolean'],
        ]);

        $site = Site::query()->find($id);
        if (! $site) {
            return response()->json(['message' => 'Site not found'], 404);
        }
        $this->authorizeSiteAccessFor($site);

        $before = (bool) $site->require_machine_scan;
        $after = (bool) $data['require_machine_scan'];
        if ($before !== $after) {
            $site->forceFill(['require_machine_scan' => $after])->save();
            $log->recordForSubject(
                'site_industrial_settings_updated',
                $site,
                ['require_machine_scan' => $before],
                ['require_machine_scan' => $after]
            );
        }

        return response()->json([
            'message' => 'Site settings updated',
            'data' => ['id' => $site->id, 'require_machine_scan' => $after],
        ]);
    }
}
