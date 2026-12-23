<?php

namespace App\Services;

use App\Repositories\AssetMediaRepository;
use App\Support\Uploads\UploadKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetMediaService extends BaseService
{
    /**
     * Asset media service constructor.
     *
     * @param  \App\Repositories\AssetMediaRepository $assetMediaRepository
     */
    public function __construct(
        private AssetMediaRepository $assetMediaRepository
    ) {
        parent::__construct($assetMediaRepository);
    }

    /**
     * Normalize incoming file_url and move tmp files onto the private disk.
     *
     * @param  array<string, mixed>  $data
     */
    public function create($data)
    {
        $assetId = isset($data['asset_id']) ? (int) $data['asset_id'] : null;
        $data['file_url'] = $this->normalizeAssetMediaPath((string) ($data['file_url'] ?? ''), $assetId);

        return parent::create($data);
    }

    /**
     * Normalize file_url on update when provided.
     *
     * @param  \App\Models\AssetMedia $assetMedia
     * @param  array<string, mixed>  $data
     */
    public function update($assetMedia, array $data)
    {
        if (array_key_exists('file_url', $data)) {
            $assetId = isset($data['asset_id']) ? (int) $data['asset_id'] : (int) $assetMedia->asset_id;
            $data['file_url'] = $this->normalizeAssetMediaPath((string) ($data['file_url'] ?? ''), $assetId);
        }

        return parent::update($assetMedia, $data);
    }

    private function normalizeAssetMediaPath(string $incoming, ?int $assetId): string
    {
        $incoming = trim($incoming);
        if ($incoming === '') {
            throw ValidationException::withMessages([
                'file_url' => ['file_url is required.'],
            ]);
        }

        // A file already on the private disk (e.g. an edit form sending back the signed
        // link it was given) is kept as its path, so the stored value never expires.
        $privatePath = MediaService::privatePath($incoming);
        if ($privatePath !== null) {
            if (! str_starts_with($privatePath, 'assets/')) {
                throw ValidationException::withMessages([
                    'file_url' => ['file_url must be an uploaded file or one of this asset\'s files.'],
                ]);
            }

            return $privatePath;
        }

        $normalized = $this->normalizeToStorageRelativePath($incoming);

        if (MediaService::checkFileExistence('tmp', $normalized)) {
            $folder = 'assets/' . ($assetId ?: 'general');

            // P1-25 (BE-21): copy now; the temporary file is deleted once the save commits.
            $moved = MediaService::move('tmp', MediaService::PRIVATE_DISK, $normalized, $folder, UploadKind::MEDIA, keepSource: true);
            DB::afterCommit(fn () => MediaService::deleteFile('tmp', $normalized));

            return $moved;
        }

        return $normalized;
    }

    private function normalizeToStorageRelativePath(string $path): string
    {
        $value = str_replace('\\', '/', trim($path));

        if (preg_match('#^https?://#i', $value)) {
            $parsedPath = parse_url($value, PHP_URL_PATH);
            if (is_string($parsedPath) && $parsedPath !== '') {
                $value = rawurldecode($parsedPath);
            }
        }

        $value = ltrim($value, '/');

        if (str_starts_with($value, 'storage/')) {
            $value = substr($value, strlen('storage/'));
        }

        if (str_starts_with($value, 'tmp/')) {
            $value = substr($value, strlen('tmp/'));
        }

        return $value;
    }
}
