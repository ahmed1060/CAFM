<?php

namespace App\Http\Controllers\Dashboard\ReferenceData;

use App\Enums\CompanyIndustryEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CompanyIndustryController extends Controller
{
    /**
     * List company industries for dropdowns (id + name).
     * GET /api/v1/company-industries
     */
    public function index(): JsonResponse
    {
        return response()->json(['data' => CompanyIndustryEnum::listForApi()]);
    }
}
