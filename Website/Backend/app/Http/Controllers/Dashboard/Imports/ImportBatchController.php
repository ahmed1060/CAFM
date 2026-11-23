<?php

namespace App\Http\Controllers\Dashboard\Imports;

use App\Http\Controllers\Controller;
use App\Models\ImportBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImportBatchController extends Controller
{
    /**
     * Poll import batch status and result (same payload shape as synchronous import when completed).
     */
    public function show(Request $request, string $uuid): JsonResponse
    {
        $batch = ImportBatch::query()->where('uuid', $uuid)->first();

        if (! $batch) {
            return response()->json(['message' => 'Import batch not found.'], 404);
        }

        $user = $request->user();
        if ($batch->user_id !== $user->id && ! $user->isSuperAdminOrCompanyAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($batch->toStatusPayload());
    }
}
