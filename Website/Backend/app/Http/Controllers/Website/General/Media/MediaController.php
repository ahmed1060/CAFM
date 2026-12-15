<?php

namespace App\Http\Controllers\Website\General\Media;

use App\Http\Controllers\Controller;
use App\Services\MediaService;
use App\Support\Uploads\UploadKind;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    /**
     * Upload a single temporary file.
     */
    public function upload(Request $request): JsonResponse
    {
        MediaService::ensureTmpDiskReady();

        $request->validate([
            // Images or PDFs, checked by content, up to 20 MB (SEC-04).
            'file' => UploadKind::rules(UploadKind::MEDIA),
        ]);

        $path = MediaService::uploadTempFile($request, 'file', 'tmp');

        return $this->responseData(['path' => $path]);
    }

    /**
     * Upload multiple temporary files.
     */
    public function uploadMultiple(Request $request): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array'],
            // Images or PDFs, checked by content, up to 20 MB each (SEC-04).
            'files.*' => UploadKind::rules(UploadKind::MEDIA),
        ]);

        $paths = MediaService::uploadTempFiles($request, 'files', 'tmp');

        return $this->responseData(['paths' => $paths]);
    }

    /**
     * Upload a single chunk of a larger file.
     *
     * This mirrors the chunked upload flow from the reference project,
     * without audio/video format conversions for now.
     */
    public function uploadChunk(Request $request): JsonResponse
    {
        MediaService::ensureTmpDiskReady();

        $request->validate([
            'file' => ['required', 'file'],
            'folder_name' => ['nullable', 'string'],
        ]);

        $file = $request->file('file');
        $originalName = MediaService::cleanFileName($file->getClientOriginalName());
        $originalExtension = $file->getClientOriginalExtension();
        $providedFolderName = $request->input('folder_name');

        // Determine the folder name
        if ($providedFolderName && Storage::disk('tmp')->exists($providedFolderName)) {
            $folderName = $providedFolderName;

            // Validate the file extension of existing chunks
            $existingExtension = MediaService::getExpectedExtension($folderName);
            if ($existingExtension && $existingExtension !== $originalExtension) {
                $this->throwValidationException(__('messages.all_chunks_in_the_folder_must_have_the_same_file_extension'));
            }
        } else {
            $folderName = Str::random(60);
            MediaService::setExpectedExtension($folderName, $originalExtension);
        }

        $filePath = $file->getRealPath();

        // Get the list of existing chunks and index
        $existingChunks = MediaService::listChunksWithFileName('tmp', $originalName, $folderName);
        $chunkIndex = count($existingChunks) + 1;

        // Define chunk name and path
        $chunkName = "{$folderName}/{$originalName}";
        $chunkPath = "{$chunkName}.part{$chunkIndex}";

        // Store the chunk
        Storage::disk('tmp')->put($chunkPath, file_get_contents($filePath));

        return $this->responseData([
            'chunk_name' => $chunkName,
            'folder_name' => $folderName,
            'status' => 'Chunk uploaded',
        ]);
    }

    /**
     * Merge all uploaded chunks into a single file.
     */
    public function completeChunkUpload(Request $request): JsonResponse
    {
        MediaService::ensureTmpDiskReady();

        $request->validate([
            'chunk_name' => ['required', 'string'],
        ]);

        $chunkName = $request->input('chunk_name');
        $directory = storage_path('app/tmp/'); // matches tmp disk root
        $finalFilePath = $directory.$chunkName;

        if (! is_dir(dirname($finalFilePath))) {
            mkdir(dirname($finalFilePath), 0755, true);
        }

        if (! file_exists($finalFilePath)) {
            touch($finalFilePath);
        }

        $finalFile = fopen($finalFilePath, 'ab');
        $existingChunks = MediaService::listChunksWithFileName('tmp', $chunkName);
        $totalChunks = count($existingChunks);

        for ($i = 1; $i <= $totalChunks; $i++) {
            $chunkPath = $directory.$chunkName.".part{$i}";
            if (file_exists($chunkPath)) {
                $chunk = fopen($chunkPath, 'rb');
                stream_copy_to_stream($chunk, $finalFile);
                fclose($chunk);

                unlink($chunkPath);
            }
        }

        fclose($finalFile);

        return $this->responseData([
            'status' => 'Upload completed',
            'path' => $chunkName,
        ]);
    }
}
