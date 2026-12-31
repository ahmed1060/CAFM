<?php

namespace App\Services;

use App\Enums\ImportBatchStatus;
use App\Jobs\ProcessImportBatchJob;
use App\Models\ImportBatch;
use App\Models\User;
use App\Support\TemplateSite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class QueuedImportService
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function queue(UploadedFile $file, string $type, array $options, int $userId): ImportBatch
    {
        if (isset($options['site_id'])) {
            TemplateSite::assertFor($file, (int) $options['site_id'], User::query()->findOrFail($userId));
        }

        $uuid = (string) Str::uuid();

        // The request's `mimes:xlsx,xls` rule checks the content. Prefer the detected type for the
        // stored extension, so a client's file name never chooses it (SEC-04).
        $ext = strtolower((string) $file->guessExtension());
        if (! in_array($ext, ['xlsx', 'xls'], true)) {
            $ext = strtolower($file->getClientOriginalExtension());
        }
        if (! in_array($ext, ['xlsx', 'xls'], true)) {
            $ext = 'xlsx';
        }

        $disk = config('filesystems.imports_pending_disk', 'local');
        Storage::disk($disk)->makeDirectory('imports/pending');

        $storedPath = $file->storeAs('imports/pending', $uuid . '.' . $ext, $disk);

        if (! is_string($storedPath) || $storedPath === '' || ! Storage::disk($disk)->exists($storedPath)) {
            throw new RuntimeException('Could not store import file. Check storage permissions and IMPORT_PENDING_DISK.');
        }

        $this->relaxLocalImportPermissions($disk, $storedPath);

        $batch = ImportBatch::query()->create([
            'uuid' => $uuid,
            'user_id' => $userId,
            'type' => $type,
            'status' => ImportBatchStatus::PENDING,
            'options' => $options === [] ? null : $options,
            'stored_path' => $storedPath,
            'original_filename' => $file->getClientOriginalName(),
        ]);

        if (config('queue.import_sync', false)) {
            ProcessImportBatchJob::dispatchSync($batch->id, $storedPath);
        } else {
            // Push during the HTTP request (not after-commit) so a Redis failure
            // surfaces as 500 instead of leaving the batch stuck in pending forever.
            // P1-37: the job puts itself on the exports queue (Horizon's supervisor-exports).
            ProcessImportBatchJob::dispatch($batch->id, $storedPath);
        }

        Log::info('Import batch queued', [
            'import_batch_id' => $batch->id,
            'uuid' => $batch->uuid,
            'type' => $type,
            'user_id' => $userId,
            'stored_path' => $storedPath,
            'queue_connection' => config('queue.default'),
        ]);

        return $batch->fresh();
    }

    /**
     * Queue workers often run as a different Linux user than PHP-FPM; default
     * umask can leave files at 0600 so the worker cannot read them. Pending
     * imports are not web-public; 0644 / 0755 is acceptable for local disk.
     */
    private function relaxLocalImportPermissions(string $diskName, string $storedPath): void
    {
        if (config("filesystems.disks.{$diskName}.driver") !== 'local') {
            return;
        }

        $disk = Storage::disk($diskName);

        foreach (['imports', 'imports/pending'] as $relative) {
            $dir = $disk->path($relative);
            if (is_dir($dir)) {
                @chmod($dir, 0755);
            }
        }

        $absolute = $disk->path($storedPath);
        if (is_file($absolute)) {
            @chmod($absolute, 0644);
        }
    }

    /**
     * @return array{message: string, import_batch: array<string, mixed>, realtime: array{channel: string, event: string, uuid: string, type: string, user_id: int}}
     */
    public function toAcceptedPayload(ImportBatch $batch): array
    {
        return [
            'message' => 'Import queued.',
            'import_batch' => [
                'id' => $batch->id,
                'uuid' => $batch->uuid,
                'type' => $batch->type,
                'status' => $batch->status,
                'original_filename' => $batch->original_filename,
                'status_url' => url('/api/v1/import-batches/' . $batch->uuid),
            ],
            'realtime' => [
                'channel' => 'import-batches.'.$batch->user_id,
                'event' => 'ImportBatchUpdated',
                'uuid' => $batch->uuid,
                'type' => $batch->type,
                'user_id' => $batch->user_id,
            ],
        ];
    }
}
