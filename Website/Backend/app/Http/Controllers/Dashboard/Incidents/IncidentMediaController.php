<?php

namespace App\Http\Controllers\Dashboard\Incidents;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Incidents\StoreIncidentMediaForIncidentRequest;
use App\Http\Resources\Dashboard\IncidentMediaResource;
use App\Services\IncidentMediaService;
use App\Services\IncidentService;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Support\Facades\Auth;

class IncidentMediaController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct(
        private IncidentMediaService $incidentMediaService,
        private IncidentService $incidentService
    ) {
        $this->middleware('permission:'.PermissionEnum::INCIDENTS_EDIT)->only(['storeForIncident']);
    }

    /**
     * Store multiple incident media records for a single incident.
     */
    public function storeForIncident(StoreIncidentMediaForIncidentRequest $request, string $incident)
    {
        $incidentModel = $this->incidentService->findFirst(['id' => $incident], null, true);

        if (! $incidentModel) {
            return $this->showMessage('Incident not found', 404);
        }

        $this->authorizeSiteAccessFor($incidentModel);

        $created = $this->incidentMediaService->attach($incidentModel, $request->validated()['media'], Auth::id());

        return $this->responseResource(
            IncidentMediaResource::collection($created),
            ['message' => 'Incident media created successfully'],
            201
        );
    }
}
