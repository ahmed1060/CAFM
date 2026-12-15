<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\IncidentMedia;
use App\Repositories\IncidentMediaRepository;
use App\Support\Uploads\UploadKind;
use Illuminate\Validation\ValidationException;

class IncidentMediaService extends BaseService
{
    public function __construct(
        private IncidentMediaRepository $incidentMediaRepository
    ) {
        parent::__construct($incidentMediaRepository);
    }

    /**
     * Attach media to an incident from the values a client sent.
     *
     * - A tmp path from POST /api/v1/media/upload(-multiple) is moved onto the private
     *   disk (P1-13) and stored as its private path.
     * - One of this incident's own private files, sent back as its signed link, is
     *   stored as its path so the stored value never expires.
     * - Any other absolute URL is stored as-is, as before.
     *
     * @param  array<int, mixed>  $values
     * @return array<int, IncidentMedia>
     */
    public function attach(Incident $incident, array $values, ?int $uploadedBy): array
    {
        $folder = 'incidents/'.$incident->id;
        $created = [];
        $existing = $incident->media()->pluck('file_url')->all();

        foreach ($values as $raw) {
            if (! is_string($raw) || trim($raw) === '') {
                continue;
            }

            $raw = trim($raw);
            // FRM-05: a photo the incident already has is not added a second time.
            if ($this->alreadyAttached($raw, $existing)) {
                continue;
            }
            $fileUrl = $this->storedValue($raw, $folder);

            $created[] = $incident->media()->create([
                'file_url' => $fileUrl,
                'uploaded_by' => $uploadedBy,
                'uploaded_at' => now(),
            ]);
            $existing[] = $fileUrl;
        }

        return $created;
    }

    /**
     * Remove the incident's photos with these ids (FRM-05). Ids of other
     * incidents' photos are ignored.
     *
     * @param  array<int, int|string>  $ids
     */
    public function remove(Incident $incident, array $ids): int
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if ($ids === []) {
            return 0;
        }

        return $incident->media()->whereKey($ids)->get()->each->delete()->count();
    }

    /**
     * @param  array<int, string|null>  $existing
     */
    private function alreadyAttached(string $raw, array $existing): bool
    {
        foreach ($existing as $stored) {
            if (MediaService::isSameFile($raw, $stored)) {
                return true;
            }
        }

        return false;
    }

    private function storedValue(string $raw, string $folder): string
    {
        $privatePath = MediaService::privatePath($raw);
        if ($privatePath !== null) {
            if (! str_starts_with($privatePath, $folder.'/')) {
                throw ValidationException::withMessages([
                    'media' => ['Each media item must be a newly uploaded file or one of this incident\'s files.'],
                ]);
            }

            return $privatePath;
        }

        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }

        // Normalize tmp path: strip leading "storage/" or "tmp/" prefixes
        $normalized = ltrim(str_replace('\\', '/', $raw), '/');
        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        }
        if (str_starts_with($normalized, 'tmp/')) {
            $normalized = substr($normalized, strlen('tmp/'));
        }

        if (! MediaService::checkFileExistence('tmp', $normalized)) {
            throw ValidationException::withMessages([
                'media' => [
                    "Temporary file not found or expired: {$raw}. "
                    .'Upload your files first via POST /api/v1/media/upload-multiple and pass the returned paths in the media array.',
                ],
            ]);
        }

        return MediaService::move('tmp', MediaService::PRIVATE_DISK, $normalized, $folder, UploadKind::IMAGE);
    }
}
