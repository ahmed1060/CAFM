<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class ImportBatchChunkResultStorage
{
    private function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('filesystems.imports_pending_disk', 'local'));
    }

    public function chunkPath(int $importBatchId, int $chunkIndex): string
    {
        return "imports/chunks/{$importBatchId}/{$chunkIndex}.json";
    }

    public function chunkDirectory(int $importBatchId): string
    {
        return "imports/chunks/{$importBatchId}";
    }

    /**
     * @param  array{created: array, errors: array}  $result
     */
    public function store(int $importBatchId, int $chunkIndex, array $result): void
    {
        $disk = $this->disk();
        $disk->makeDirectory($this->chunkDirectory($importBatchId));

        $disk->put(
            $this->chunkPath($importBatchId, $chunkIndex),
            json_encode($result, JSON_THROW_ON_ERROR)
        );
    }

    /**
     * @return array{created: array, errors: array}
     */
    public function mergeAll(int $importBatchId): array
    {
        $disk = $this->disk();
        $directory = $this->chunkDirectory($importBatchId);

        if (! $disk->exists($directory)) {
            return ['created' => [], 'errors' => []];
        }

        $created = [];
        $errors = [];

        $files = collect($disk->files($directory))
            ->filter(fn (string $path) => str_ends_with($path, '.json'))
            ->sort()
            ->values();

        foreach ($files as $path) {
            $decoded = json_decode($disk->get($path), true);

            if (! is_array($decoded)) {
                continue;
            }

            $created = array_merge($created, $decoded['created'] ?? []);
            $errors = array_merge($errors, $decoded['errors'] ?? []);
        }

        return ['created' => $created, 'errors' => $errors];
    }

    public function deleteAll(int $importBatchId): void
    {
        $disk = $this->disk();
        $directory = $this->chunkDirectory($importBatchId);

        if ($disk->exists($directory)) {
            $disk->deleteDirectory($directory);
        }
    }
}
