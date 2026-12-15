<?php

namespace App\Services;

use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use App\Support\PublicErrorMessage;
use App\Support\Uploads\UploadKind;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WorkOrderPhotoAttachmentService
{
    /**
     * Copy files from the tmp disk onto the private disk and create work_order_media rows; the tmp
     * files are deleted once the transaction around the call commits (right away when there is none).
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

        // A photo already attached to this work order (sent back as its signed link)
        // needs no move and no second row.
        $paths = array_values(array_filter(
            $paths,
            fn (string $path) => ! str_starts_with((string) MediaService::privatePath($path), $folder.'/')
        ));
        if ($paths === []) {
            return 0;
        }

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
                // P1-25 (BE-21): copy now and delete the temporary file only after the surrounding
                // transaction commits, so a rollback leaves the upload in place for a retry.
                $movedPath = MediaService::move('tmp', MediaService::PRIVATE_DISK, $path, $folder, UploadKind::IMAGE, keepSource: true);
                DB::afterCommit(fn () => MediaService::deleteFile('tmp', $path));
                WorkOrderMedia::create([
                    'work_order_id' => $workOrder->id,
                    // The private-disk path; responses turn it into a signed link.
                    'file_url' => $movedPath,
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
                    'photos' => [PublicErrorMessage::for($e, 'Could not attach photo for path: '.$path.'.')],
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
            $own = MediaService::privatePath($p);
            if ($own !== null) {
                $out[] = $own;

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
