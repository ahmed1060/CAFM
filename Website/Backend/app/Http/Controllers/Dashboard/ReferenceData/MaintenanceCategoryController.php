<?php

namespace App\Http\Controllers\Dashboard\ReferenceData;

use App\Enums\MaintenanceCategoryEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class MaintenanceCategoryController extends Controller
{
    /**
     * List maintenance categories for dropdowns (id + name).
     * GET /api/v1/maintenance-categories
     */
    public function index(): JsonResponse
    {
        return response()->json(['data' => MaintenanceCategoryEnum::listForApi()]);
    }
}
