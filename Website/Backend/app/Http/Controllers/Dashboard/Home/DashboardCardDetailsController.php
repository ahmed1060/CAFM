<?php

namespace App\Http\Controllers\Dashboard\Home;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\AssetResource;
use App\Http\Resources\Dashboard\CorrectiveWorkOrderListResource;
use App\Http\Resources\Dashboard\OpenPpmFromWorkOrderResource;
use App\Http\Resources\Dashboard\WorkOrderCardDetailResource;
use App\Services\DashboardCardService;
use App\Support\DashboardDateRange;
use App\Support\HomeDashboardScope;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class DashboardCardDetailsController extends Controller
{
    public function __construct(
        private DashboardCardService $dashboardCardService
    ) {
        // Owner decision (Dec 22): the home dashboard needs its permission; the web page already
        // asked for it, the API didn't, so a role without it could read the site's dashboard.
        $this->middleware('permission:'.PermissionEnum::DASHBOARD_HOME_VIEW);
    }

    public function __invoke(Request $request, string $card_key)
    {
        $user = $request->user();
        if (! $user) {
            return $this->showMessage('Unauthenticated.', 401);
        }

        if (! in_array($card_key, DashboardCardService::cardKeys(), true)) {
            return $this->showMessage('Card not found.', 404);
        }

        try {
            $dateRange = DashboardDateRange::resolve($request);
        } catch (ValidationException $e) {
            throw $e;
        }

        $scope = HomeDashboardScope::resolve($request, $user);
        $siteIds = $scope['site_ids'];

        $items = $this->dashboardCardService->details($card_key, $request, $siteIds, $dateRange);

        $resource = match ($card_key) {
            DashboardCardService::CARD_SOFT_SERVICES_PPM,
            DashboardCardService::CARD_HARD_SERVICES_PPM => OpenPpmFromWorkOrderResource::collection($items),
            DashboardCardService::CARD_OPEN_PPMS_PENDING => OpenPpmFromWorkOrderResource::collection($items),
            DashboardCardService::CARD_OPEN_CORRECTIVE => CorrectiveWorkOrderListResource::collection($items),
            DashboardCardService::CARD_COMPLETED_PPM => OpenPpmFromWorkOrderResource::collection($items),
            DashboardCardService::CARD_COMPLETED_CORRECTIVE => CorrectiveWorkOrderListResource::collection($items),
            DashboardCardService::CARD_PPM_SLA_BREACHES => OpenPpmFromWorkOrderResource::collection($items),
            DashboardCardService::CARD_CORRECTIVE_SLA_BREACHES => CorrectiveWorkOrderListResource::collection($items),
            DashboardCardService::CARD_ACTIVE_ASSETS => AssetResource::collection($items),
            default => WorkOrderCardDetailResource::collection($items),
        };

        return $this->responseData([
            'card_key' => $card_key,
            // P1-36: with ?page= the list is paginated; keep its data, links and meta.
            'details' => $items instanceof LengthAwarePaginator
                ? $resource->response()->getData(true)
                : $resource,
            'filters' => [
                'applied' => [
                    'company_id' => $scope['company_id'],
                    'site_id' => $scope['site_id'],
                    'date_preset' => $dateRange['preset'],
                    'start_date' => $dateRange['start']->toDateString(),
                    'end_date' => $dateRange['end']->toDateString(),
                    'custom_override' => $dateRange['custom_override'],
                    'search_key' => $request->input('search_key'),
                    'status' => $request->input('status'),
                ],
            ],
        ]);
    }
}
