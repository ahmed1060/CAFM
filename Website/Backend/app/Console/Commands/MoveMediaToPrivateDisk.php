<?php

namespace App\Console\Commands;

use App\Models\AssetMedia;
use App\Models\IncidentMedia;
use App\Models\WorkOrderMedia;
use App\Services\MediaService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Release step for P1-13 (plan 7.4): move asset, incident and work-order
 * attachments from the public disk to the private disk and store their paths
 * instead of public URLs. Safe to run more than once.
 */
class MoveMediaToPrivateDisk extends Command
{
    protected $signature = 'media:move-to-private {--dry-run : Report what would move without changing anything}';

    protected $description = 'Move asset, incident and work-order attachments to the private disk and store their paths';

    /** @var array<class-string<Model>, string> */
    private const MODELS = [
        AssetMedia::class => 'asset_media',
        IncidentMedia::class => 'incident_media',
        WorkOrderMedia::class => 'work_order_media',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $public = Storage::disk('public');
        $private = Storage::disk(MediaService::PRIVATE_DISK);
        $rows = [];

        foreach (self::MODELS as $model => $table) {
            $counts = ['moved' => 0, 'already_private' => 0, 'external' => 0, 'other_folder' => 0, 'missing' => 0, 'failed' => 0];

            $model::withTrashed()->orderBy('id')->chunkById(200, function ($records) use (&$counts, $dryRun, $public, $private, $table) {
                foreach ($records as $record) {
                    $stored = (string) $record->file_url;
                    $path = MediaService::relativePath($stored);

                    if ($path === null) {
                        $counts['external']++;

                        continue;
                    }

                    if (! MediaService::isPrivateMediaPath($path)) {
                        $counts['other_folder']++;
                        $this->line("  {$table} #{$record->id}: left as is, not in an attachment folder");

                        continue;
                    }

                    if ($private->exists($path)) {
                        // Copied on an earlier run, or shared with another row.
                        if ($stored !== $path) {
                            $counts['already_private']++;
                            if (! $dryRun) {
                                $record->forceFill(['file_url' => $path])->saveQuietly();
                            }
                        }

                        continue;
                    }

                    if (! $public->exists($path)) {
                        $counts['missing']++;
                        $this->line("  {$table} #{$record->id}: file not found on the public disk");

                        continue;
                    }

                    if ($dryRun) {
                        $counts['moved']++;

                        continue;
                    }

                    $stream = $public->readStream($path);
                    $written = is_resource($stream) && $private->writeStream($path, $stream);
                    if (is_resource($stream)) {
                        fclose($stream);
                    }

                    if (! $written || $private->size($path) !== $public->size($path)) {
                        $private->delete($path);
                        $counts['failed']++;
                        $this->error("  {$table} #{$record->id}: copy failed, left on the public disk");

                        continue;
                    }

                    $record->forceFill(['file_url' => $path])->saveQuietly();
                    $public->delete($path);
                    $counts['moved']++;
                }
            });

            $rows[] = array_merge([$table], array_values($counts));
        }

        $this->table(['Table', 'Moved', 'Path stored', 'External link', 'Other folder', 'Missing', 'Failed'], $rows);
        $this->info($dryRun ? 'Dry run: nothing was changed.' : 'Done.');

        return collect($rows)->contains(fn (array $row) => $row[6] > 0) ? self::FAILURE : self::SUCCESS;
    }
}
