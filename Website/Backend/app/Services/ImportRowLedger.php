<?php

namespace App\Services;

use App\Models\ImportRow;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Makes a row of an import file count once (BE-14).
 *
 * The record and the note of which row made it are saved together or not at all. So a chunk that is
 * tried again after it stopped half way goes on from where it stopped, and a file uploaded again to
 * the same site adds only the rows that aren't in the system. A row whose record was deleted since
 * is imported again.
 */
class ImportRowLedger
{
    public const CREATED = 'created';

    /** The same row was already imported by an earlier upload; nothing was added. */
    public const ALREADY_IMPORTED = 'already_imported';

    /**
     * @param  array<string, mixed>  $options  the chunk's options; without import_batch_id nothing is recorded
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model  what the row makes
     * @param  callable(): array<string, mixed>  $create  makes the record and returns its line for the report (id, row...)
     * @return array{0: self::CREATED|self::ALREADY_IMPORTED, 1: array<string, mixed>}
     */
    public function once(array $options, int $row, ?string $contentKey, string $model, callable $create): array
    {
        if (! isset($options['import_batch_id']) || $contentKey === null) {
            return [self::CREATED, $create()];
        }

        $batchId = (int) $options['import_batch_id'];
        $fingerprint = $this->fingerprint($options, $contentKey);

        try {
            $line = DB::transaction(function () use ($fingerprint, $batchId, $row, $create) {
                // Saved first: a second job with the same row waits here until this one has finished.
                $entry = ImportRow::query()->where('fingerprint', $fingerprint)->first() ?? new ImportRow(['fingerprint' => $fingerprint]);
                $entry->fill(['import_batch_id' => $batchId, 'row' => $row, 'record_id' => null, 'created' => null])->save();

                $line = $create();
                $entry->update(['record_id' => $line['id'] ?? null, 'created' => $line]);

                return $line;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Another job imported the row meanwhile. Any other duplicate (a serial number...) is the row's own error.
            return $this->alreadyDone($fingerprint, $batchId, $row, $model) ?? throw $e;
        }

        return [self::CREATED, $line];
    }

    /**
     * What a row already made, or null when it still has to be imported.
     *
     * @param  array<string, mixed>  $options
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @return array{0: self::CREATED|self::ALREADY_IMPORTED, 1: array<string, mixed>}|null
     */
    public function find(array $options, int $row, ?string $contentKey, string $model): ?array
    {
        return isset($options['import_batch_id']) && $contentKey !== null
            ? $this->alreadyDone($this->fingerprint($options, $contentKey), (int) $options['import_batch_id'], $row, $model)
            : null;
    }

    /**
     * What a batch's rows made, for the report of an import that stopped half way.
     *
     * @return list<array<string, mixed>>
     */
    public function createdBy(int $batchId): array
    {
        return ImportRow::query()
            ->where('import_batch_id', $batchId)
            ->whereNotNull('record_id')
            ->orderBy('row')
            ->pluck('created')
            ->filter()
            ->values()
            ->all();
    }

    /** @param  array<string, mixed>  $options */
    private function fingerprint(array $options, string $contentKey): string
    {
        return hash('sha256', implode('|', [
            $options['import_type'] ?? '',
            'site:' . ($options['site_id'] ?? ''),
            'company:' . ($options['company_id'] ?? ''),
            $contentKey,
        ]));
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @return array{0: string, 1: array<string, mixed>}|null
     */
    private function alreadyDone(string $fingerprint, int $batchId, int $row, string $model): ?array
    {
        $entry = ImportRow::query()->where('fingerprint', $fingerprint)->first();
        if ($entry === null || $entry->record_id === null || ! $model::query()->whereKey($entry->record_id)->exists()) {
            return null;
        }

        return (int) $entry->import_batch_id === $batchId && (int) $entry->row === $row
            ? [self::CREATED, (array) $entry->created]
            : [self::ALREADY_IMPORTED, (array) $entry->created];
    }
}
