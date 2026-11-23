<?php

namespace App\Http\Controllers\Dashboard\ReferenceData;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ServiceTypeController extends Controller
{
    /**
     * List service types for dropdowns (id + name).
     * For MAINTENANCE service type, includes maintenance_categories.
     * GET /api/v1/service-types
     */
    public function index(): JsonResponse
    {
        $serviceTypes = ServiceTypeEnum::listForApi();

        // Add maintenance categories to MAINTENANCE service type
        foreach ($serviceTypes as &$serviceType) {
            if ($serviceType['id'] === ServiceTypeEnum::MAINTENANCE) {
                $serviceType['maintenance_categories'] = MaintenanceCategoryEnum::listForApi();
            }
        }

        return response()->json(['data' => $serviceTypes]);
    }
}
