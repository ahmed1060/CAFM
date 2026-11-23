<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    private static string $extensionsFileName = 'expected_extension.json';

    /**
     * Ensure the tmp disk root exists so uploads and chunked writes do not fail on a fresh deploy.
     */
    public static function ensureTmpDiskReady(): void
    {
        File::ensureDirectoryExists(storage_path('app/tmp'));
    }

    /**
     * Upload a temporary file to the tmp disk (no ffmpeg conversions here).
     */
    public static function uploadTempFile(Request $request, string $key, string $disk = 'tmp'): string
    {
        try {
            if (! $request->hasFile($key)) {
                throw ValidationException::withMessages(['message' => __('common.file_not_found')]);
            }

            $file = $request->file($key);
            $randomString = Str::random(40);
            $originalName = self::cleanFileName($file->getClientOriginalName());

            return $file->storeAs('/'.$randomString, $originalName, ['disk' => $disk]);
        } catch (\Throwable $e) {
            Log::error('Error uploading file: '.$e->getMessage());

            throw ValidationException::withMessages([
                'message' => __('common.file_upload_error'),
            ]);
        }
    }

    /**
     * Upload multiple temporary files to the tmp disk.
     *
     * @return array<int, string>
     */
    public static function uploadTempFiles(Request $request, string $key, string $disk = 'tmp'): array
    {
        try {
            if (! $request->hasFile($key)) {
                throw ValidationException::withMessages(['message' => __('common.file_not_found')]);
            }

            $files = $request->file($key);
            $files = is_array($files) ? $files : [$files];
            $paths = [];

            foreach ($files as $file) {
                $randomString = Str::random(40);
                $originalName = self::cleanFileName($file->getClientOriginalName());
                $paths[] = $file->storeAs('/'.$randomString, $originalName, ['disk' => $disk]);
            }

            return $paths;
        } catch (\Throwable $e) {
            Log::error('Error uploading files: '.$e->getMessage());

            throw ValidationException::withMessages([
                'message' => __('common.file_upload_error'),
            ]);
        }
    }

    public static function cleanFileName(string $string): string
    {
        $string = str_replace(' ', '-', $string);

        return preg_replace('/-+/', '-', $string);
    }

    /**
     * Move a list of files from one disk to another.
     */
    public static function moveBulkOfFiles(string $fromDisk = 'tmp', string $toDisk = 'public', iterable $files = [], ?string $folder = null): void
    {
        foreach ($files as $file) {
            self::move($fromDisk, $toDisk, $file, $folder);
        }
    }

    /**
     * Check if file exists and move it.
     */
    public static function move(string $fromDisk = 'tmp', string $toDisk = 'public', string $name = '', ?string $folder = null): string
    {
        if (! self::checkFileExistence($fromDisk, $name)) {
            throw ValidationException::withMessages(['message' => __('common.file_not_found')]);
        }

        $sourceName = $name;
        $contents = Storage::disk($fromDisk)->get($name);

        if ($folder) {
            $name = $folder.'/'.basename($name);
        }

        Storage::disk($toDisk)->put($name, $contents);
        // Delete the original tmp file (not the destination name)
        Storage::disk($fromDisk)->delete($sourceName);

        return $name;
    }

    /**
     * Public URL for a file stored on the public disk or already persisted as an absolute URL.
     * Use this when serving paths saved via asset('storage/...') or relative paths under storage/app/public.
     */
    public static function publicUrl(?string $stored): string
    {
        if ($stored === null || $stored === '') {
            return '';
        }

        $stored = trim($stored);
        if (preg_match('#^https?://#i', $stored)) {
            $path = parse_url($stored, PHP_URL_PATH);
            if (is_string($path) && str_starts_with($path, '/storage/')) {
                return rtrim(config('app.url'), '/').$path;
            }

            return $stored;
        }

        $path = ltrim($stored, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        return $disk->url($path);
    }

    public static function checkFileExistence(string $disk = 'tmp', string $name = ''): bool
    {
        return Storage::disk($disk)->exists($name);
    }

    public static function deleteFile(string $disk = 'tmp', string $name = ''): bool
    {
        return Storage::disk($disk)->delete($name);
    }

    public static function deleteFolder(string $disk = 'tmp', string $folder = ''): bool
    {
        return Storage::disk($disk)->deleteDirectory($folder);
    }



    public static function getExpectedExtension(string $folder): ?string
    {
        $folderPath = storage_path("app/tmp/{$folder}");
        $filePath = "{$folderPath}/".self::$extensionsFileName;

        if (! file_exists($filePath)) {
            return null;
        }

        $data = json_decode(file_get_contents($filePath), true);

        return $data['extension'] ?? null;
    }

    public static function setExpectedExtension(string $folder, string $extension): void
    {
        $folderPath = storage_path("app/tmp/{$folder}");

        if (! file_exists($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        $filePath = "{$folderPath}/".self::$extensionsFileName;
        $data = ['extension' => $extension];
        file_put_contents($filePath, json_encode($data));
    }

    /**
     * List chunk files that belong to the given file name.
     *
     * @return array<int, string>
     */
    public static function listChunksWithFileName(string $disk = 'tmp', string $fileName = '', ?string $folder = null): array
    {
        $folder = $folder ?? dirname($fileName);
        $baseName = basename($fileName);
        $folder = $folder === '.' ? '' : $folder;

        $files = $folder
            ? Storage::disk($disk)->files($folder)
            : Storage::disk($disk)->files();

        $pattern = '/^'.preg_quote($baseName, '/').'\\.part(\\d+)$/';
        $chunks = [];

        foreach ($files as $file) {
            if (basename($file) === self::$extensionsFileName) {
                continue;
            }

            if (preg_match($pattern, basename($file), $matches)) {
                $chunks[(int) $matches[1]] = $file;
            }
        }

        ksort($chunks);

        return array_values($chunks);
    }
}
