<?php

namespace App\Services;

use App\Support\Uploads\UploadKind;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    /** Disk for asset, incident and work-order attachments (P1-13). */
    public const PRIVATE_DISK = 'private';

    /** Folders on the private disk that signed links may serve. */
    public const PRIVATE_FOLDERS = ['assets/', 'incidents/', 'work-orders/'];

    private static string $extensionsFileName = 'expected_extension.json';

    /**
     * Ensure the tmp disk root exists so uploads and chunked writes do not fail on a fresh deploy.
     */
    public static function ensureTmpDiskReady(): void
    {
        File::ensureDirectoryExists(storage_path('app/tmp'));
    }

    /**
     * Upload a temporary file to the tmp disk under a server-generated name.
     * The extension comes from the detected content type, never from the client's file name (SEC-04).
     */
    public static function uploadTempFile(Request $request, string $key, string $disk = 'tmp', string $kind = UploadKind::MEDIA): string
    {
        if (! $request->hasFile($key)) {
            throw ValidationException::withMessages(['message' => __('common.file_not_found')]);
        }

        $file = $request->file($key);
        $extension = UploadKind::allowedUploadExtension($file, $kind);
        if ($extension === null) {
            throw self::unsupportedFileException($key);
        }

        try {
            return $file->storeAs('/'.Str::random(40), self::generatedFileName($extension), ['disk' => $disk]);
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
    public static function uploadTempFiles(Request $request, string $key, string $disk = 'tmp', string $kind = UploadKind::MEDIA): array
    {
        if (! $request->hasFile($key)) {
            throw ValidationException::withMessages(['message' => __('common.file_not_found')]);
        }

        $files = $request->file($key);
        $files = is_array($files) ? $files : [$files];
        $extensions = [];
        foreach ($files as $index => $file) {
            $extension = UploadKind::allowedUploadExtension($file, $kind);
            if ($extension === null) {
                throw self::unsupportedFileException($key.'.'.$index);
            }
            $extensions[$index] = $extension;
        }

        try {
            $paths = [];
            foreach ($files as $index => $file) {
                $paths[] = $file->storeAs('/'.Str::random(40), self::generatedFileName($extensions[$index]), ['disk' => $disk]);
            }

            return $paths;
        } catch (\Throwable $e) {
            Log::error('Error uploading files: '.$e->getMessage());

            throw ValidationException::withMessages([
                'message' => __('common.file_upload_error'),
            ]);
        }
    }

    public static function generatedFileName(string $extension): string
    {
        return Str::random(40).'.'.$extension;
    }

    private static function unsupportedFileException(string $attribute, string $kind = UploadKind::MEDIA): ValidationException
    {
        return ValidationException::withMessages([
            $attribute => [__('validation.mimes', [
                'attribute' => str_replace('_', ' ', $attribute),
                'values' => implode(', ', UploadKind::extensions($kind)),
            ])],
        ]);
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
     *
     * With a kind, the file's content must match one of the kind's allowed types, and the destination
     * gets a server-generated name with the detected extension. This also covers temporary files that
     * were uploaded before type checks existed (SEC-04).
     *
     * With keepSource, the source stays where it is (a copy), for callers inside a transaction.
     */
    public static function move(string $fromDisk = 'tmp', string $toDisk = 'public', string $name = '', ?string $folder = null, ?string $kind = null, bool $keepSource = false): string
    {
        if (! self::checkFileExistence($fromDisk, $name)) {
            throw ValidationException::withMessages(['message' => __('common.file_not_found')]);
        }

        $sourceName = $name;
        $baseName = basename($name);

        if ($kind !== null) {
            $extension = UploadKind::allowedExtension(Storage::disk($fromDisk)->path($name), $kind);
            if ($extension === null) {
                throw self::unsupportedFileException('file', $kind);
            }
            $baseName = self::generatedFileName($extension);
            $name = $baseName;
        }

        $contents = Storage::disk($fromDisk)->get($sourceName);

        if ($folder) {
            $name = $folder.'/'.$baseName;
        }

        Storage::disk($toDisk)->put($name, $contents);
        // Delete the original tmp file (not the destination name), unless the caller deletes it
        // itself once its database transaction has committed (P1-25, BE-21).
        if (! $keepSource) {
            Storage::disk($fromDisk)->delete($sourceName);
        }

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

    /**
     * Link for a stored attachment value. Files on the private disk get a
     * short-lived signed link; anything else (files not yet moved off the
     * public disk, external links) keeps its public URL.
     */
    public static function fileUrl(?string $stored): string
    {
        $path = self::privatePath($stored);

        return $path !== null ? self::signedUrl($path) : self::publicUrl($stored);
    }

    /**
     * Signed link to a file on the private disk. The signature covers the path
     * and query only, so it holds behind proxies that change the host or scheme.
     */
    public static function signedUrl(string $path): string
    {
        $relative = URL::temporarySignedRoute(
            'media.file',
            now()->addMinutes(max(1, (int) config('filesystems.signed_url_minutes', 30))),
            ['path' => $path],
            false
        );

        return rtrim((string) config('app.url'), '/').$relative;
    }

    /**
     * Private-disk path named by a stored or client-sent value, or null when the
     * value doesn't name an existing private attachment.
     */
    public static function privatePath(?string $value): ?string
    {
        $path = self::relativePath($value);
        if ($path === null || ! self::isPrivateMediaPath($path)) {
            return null;
        }

        return Storage::disk(self::PRIVATE_DISK)->exists($path) ? $path : null;
    }

    /**
     * Whether a path may be served from the private disk: inside one of the
     * attachment folders and free of traversal.
     */
    public static function isPrivateMediaPath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '..')
            || str_contains($path, '\\') || str_contains($path, "\0")) {
            return false;
        }

        foreach (self::PRIVATE_FOLDERS as $folder) {
            if (str_starts_with($path, $folder) && strlen($path) > strlen($folder)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether a value a client sent back points at a file already stored as $stored:
     * the stored value itself, its link (public or signed), or the same storage path.
     * Edit forms send existing photos back with new uploads (FRM-05).
     */
    public static function isSameFile(string $incoming, ?string $stored): bool
    {
        $incoming = trim($incoming);
        if ($stored === null || $incoming === '') {
            return false;
        }

        if ($incoming === trim($stored) || $incoming === self::fileUrl($stored)) {
            return true;
        }

        $incomingPath = self::relativePath($incoming);

        return $incomingPath !== null && $incomingPath === self::relativePath($stored);
    }

    /**
     * Storage-relative path for a stored or client-sent value: a relative path,
     * a /storage/ URL, or one of our signed media links. Null for an empty value
     * or a link to anything else.
     */
    public static function relativePath(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = str_replace('\\', '/', trim($value));
        if ($value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            $urlPath = (string) parse_url($value, PHP_URL_PATH);

            if ($urlPath === route('media.file', [], false)) {
                parse_str((string) parse_url($value, PHP_URL_QUERY), $query);
                $value = is_string($query['path'] ?? null) ? $query['path'] : '';
            } elseif (str_starts_with($urlPath, '/storage/')) {
                $value = rawurldecode($urlPath);
            } else {
                return null;
            }
        }

        $value = ltrim($value, '/');
        if (str_starts_with($value, 'storage/')) {
            $value = substr($value, strlen('storage/'));
        }

        return $value === '' ? null : $value;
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
