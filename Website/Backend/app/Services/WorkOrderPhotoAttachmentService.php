<?php

namespace App\Services;

use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use App\Support\Uploads\UploadKind;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class WorkOrderPhotoAttachmentService
{
    /**
     * Move files from the tmp disk into public storage and create work_order_media rows.
     * All tmp paths must exist before any move runs; failures surface as validation errors (no silent skips).
     *
     * @param  array<int, mixed>  $photos
     */
    public function attachFromTmpPaths(WorkOrder $workOrder, array $photos): int
    {
        $paths = $this->normalizeIncomingPaths($photos);
        if ($paths === []) {
            return 0;
        }

        $folder = 'work-orders/'.$workOrder->id;
        Storage::disk('public')->makeDirectory($folder);

        foreach ($paths as $path) {
            if (! MediaService::checkFileExistence('tmp', $path)) {
                throw ValidationException::withMessages([
                    'photos' => [
                        "Temporary file not found or expired: {$path}. Upload again using POST /api/v1/media/upload or media/upload-multiple, then send the returned path in the photos array.",
                    ],
                ]);
            }
        }

        $uploadedBy = Auth::id() ?? $workOrder->created_by;
        $count = 0;

        foreach ($paths as $path) {
            try {
                $movedPath = MediaService::move('tmp', 'public', $path, $folder, UploadKind::IMAGE);
                WorkOrderMedia::create([
                    'work_order_id' => $workOrder->id,
                    'file_url' => asset('storage/'.$movedPath),
                    'uploaded_by' => $uploadedBy,
                ]);
                $count++;
            } catch (\Throwable $e) {
                Log::error('Work order photo move failed after pre-flight', [
                    'work_order_id' => $workOrder->id,
                    'tmp_path' => $path,
                    'error' => $e->getMessage(),
                ]);

                throw ValidationException::withMessages([
                    'photos' => ['Could not attach photo for path: '.$path.'. '.$e->getMessage()],
                ]);
            }
        }

        return $count;
    }

    /**
     * @param  array<int, mixed>  $photos
     * @return array<int, string>
     */
    private function normalizeIncomingPaths(array $photos): array
    {
        $out = [];
        foreach ($photos as $p) {
            if (! is_string($p)) {
                continue;
            }
            $p = str_replace('\\', '/', trim($p));
            if ($p === '') {
                continue;
            }
            if (preg_match('#^https?://#i', $p)) {
                $path = parse_url($p, PHP_URL_PATH);
                if (! is_string($path) || $path === '') {
                    continue;
                }
                $p = rawurldecode($path);
            }
            $p = ltrim($p, '/');
            if (str_starts_with($p, 'storage/')) {
                $p = substr($p, strlen('storage/'));
            }
            if (str_starts_with($p, 'tmp/')) {
                $p = substr($p, strlen('tmp/'));
            }
            if ($p !== '') {
                $out[] = $p;
            }
        }

        return array_values(array_unique($out));
    }
}
