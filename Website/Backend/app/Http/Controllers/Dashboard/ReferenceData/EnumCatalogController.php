<?php

namespace App\Http\Controllers\Dashboard\ReferenceData;

use App\Http\Controllers\Controller;
use App\Support\EnumCatalog;
use Illuminate\Http\JsonResponse;

class EnumCatalogController extends Controller
{
    /**
     * List every fixed list the apps show (statuses, types, priorities …), each value with its id and names.
     * GET /api/v1/meta/enums
     */
    public function index(): JsonResponse
    {
        return response()->json(['data' => EnumCatalog::all()]);
    }
}
