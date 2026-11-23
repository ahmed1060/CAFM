<?php

namespace App\Http\Controllers\Dashboard\Exports;

use App\Enums\ExportBatchStatus;
use App\Exports\StreamingXlsxXml;
use App\Http\Controllers\Controller;
use App\Models\ExportBatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportBatchController extends Controller
{
    public function show(Request $request, string $uuid): JsonResponse
    {
        $batch = ExportBatch::query()->where('uuid', $uuid)->first();
        if (! $batch) {
            return response()->json(['message' => 'Export batch not found.'], 404);
        }

        $user = $request->user();
        if ($batch->user_id !== $user->id && ! $user->isSuperAdminOrCompanyAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json($batch->toStatusPayload());
    }

    public function download(Request $request, string $uuid): BinaryFileResponse|JsonResponse
    {
        $batch = ExportBatch::query()->where('uuid', $uuid)->first();
        if (! $batch) {
            return response()->json(['message' => 'Export batch not found.'], 404);
        }

        $user = $request->user();
        if ($batch->user_id !== $user->id && ! $user->isSuperAdminOrCompanyAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($batch->status !== ExportBatchStatus::COMPLETED || ! $batch->stored_path || ! is_file($batch->stored_path)) {
            return response()->json(['message' => 'Export file is not ready.'], 409);
        }

        try {
            StreamingXlsxXml::assertValidXlsxFile($batch->stored_path);
        } catch (\Throwable) {
            return response()->json(['message' => 'Export file is corrupted. Please queue a new export.'], 500);
        }

        $filename = $batch->download_filename ?: basename($batch->stored_path);
        if (! str_ends_with(strtolower($filename), '.xlsx')) {
            $filename = pathinfo($filename, PATHINFO_FILENAME) . '.xlsx';
        }

        return response()->download(
            $batch->stored_path,
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'X-Export-Filename' => $filename,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
