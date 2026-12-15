<?php

namespace App\Services;

use App\Repositories\AssetMediaRepository;
use App\Support\Uploads\UploadKind;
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
     * Normalize incoming file_url and move tmp files into public storage.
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

        $normalized = $this->normalizeToStorageRelativePath($incoming);

        if (MediaService::checkFileExistence('tmp', $normalized)) {
            $folder = 'assets/' . ($assetId ?: 'general');
            $movedPath = MediaService::move('tmp', 'public', $normalized, $folder, UploadKind::MEDIA);

            return $movedPath;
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
