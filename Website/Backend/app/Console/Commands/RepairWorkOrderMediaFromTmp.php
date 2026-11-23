<?php

namespace App\Console\Commands;

use App\Models\WorkOrderMedia;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class RepairWorkOrderMediaFromTmp extends Command
{
    protected $signature = 'work-orders:repair-media-from-tmp {--dry-run : List fixes without moving files or updating the database}';

    protected $description = 'Fix work_order_media rows: move files from tmp/local/legacy into the public disk, fix wrong URLs when the file exists under storage, and search by filename when the DB path is wrong.';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $fixed = 0;
        $skippedOk = 0;
        $missing = 0;

        WorkOrderMedia::query()->orderBy('id')->chunkById(100, function ($rows) use ($dry, &$fixed, &$skippedOk, &$missing) {
            foreach ($rows as $media) {
                $rel = $this->relativePathFromStoredUrl($media->file_url);
                if (! $rel) {
                    $missing++;
                    $this->warn("Invalid or empty file_url: id={$media->id}");

                    continue;
                }

                $rel = $this->normalizeRelativePath($rel);

                if (Storage::disk('public')->exists($rel)) {
                    $skippedOk++;

                    continue;
                }

                // Fallback: file exists on disk but path string differs
                $absolutePublic = storage_path('app/public/'.$rel);
                if (is_file($absolutePublic)) {
                    if (! $dry) {
                        $media->file_url = asset('storage/'.$rel);
                        $media->save();
                    }
                    $this->line("id={$media->id}: refreshed file_url for existing public file: {$rel}");
                    $fixed++;

                    continue;
                }

                $contents = null;
                $sourceDisk = null;
                $sourceRel = null;

                if (Storage::disk('tmp')->exists($rel)) {
                    $contents = Storage::disk('tmp')->get($rel);
                    $sourceDisk = 'tmp';
                    $sourceRel = $rel;
                } elseif (Storage::disk('local')->exists($rel)) {
                    $contents = Storage::disk('local')->get($rel);
                    $sourceDisk = 'local';
                    $sourceRel = $rel;
                }

                if ($contents === null) {
                    $foundAbs = $this->findPhysicalFileByBasename(basename($rel));
                    if ($foundAbs !== null) {
                        if ($this->repairFromFoundPath($media, $rel, $foundAbs, $dry)) {
                            $fixed++;
                        }

                        continue;
                    }

                    $this->warn("Missing on public/tmp/local (and basename search): id={$media->id} path={$rel}");
                    $missing++;

                    continue;
                }

                $ext = pathinfo($rel, PATHINFO_EXTENSION);
                $newPath = 'work-orders/'.$media->work_order_id.'/repair_'.uniqid('', true).($ext !== '' ? '.'.$ext : '');

                $this->line("id={$media->id}: {$rel} ({$sourceDisk}) -> {$newPath}");

                if ($dry) {
                    $fixed++;

                    continue;
                }

                Storage::disk('public')->put($newPath, $contents);
                Storage::disk($sourceDisk)->delete($sourceRel);

                $media->file_url = asset('storage/'.$newPath);
                $media->save();
                $fixed++;
            }
        });

        $this->info("Done. Fixed: {$fixed}, already on public disk: {$skippedOk}, still missing / invalid URL: {$missing}".($dry ? ' (dry-run)' : ''));

        return self::SUCCESS;
    }

    /**
     * When exact path fails, locate the same filename under public/tmp/legacy work-orders.
     */
    private function findPhysicalFileByBasename(string $basename): ?string
    {
        if ($basename === '' || $basename === '.' || $basename === '..') {
            return null;
        }

        $dirs = [
            storage_path('app/public'),
            storage_path('app/tmp'),
            storage_path('app/work-orders'),
        ];

        foreach ($dirs as $dir) {
            if (! is_dir($dir)) {
                continue;
            }

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS)
                );
            } catch (\Throwable) {
                continue;
            }

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getFilename() === $basename) {
                    return $file->getPathname();
                }
            }
        }

        return null;
    }

    /**
     * @return bool True if a repair was applied or would be applied (dry-run).
     */
    private function repairFromFoundPath(WorkOrderMedia $media, string $dbRel, string $foundAbs, bool $dry): bool
    {
        $publicRoot = realpath(storage_path('app/public'));
        $foundReal = realpath($foundAbs);

        if ($publicRoot && $foundReal && str_starts_with($foundReal, $publicRoot)) {
            $correctRel = str_replace('\\', '/', substr($foundReal, strlen($publicRoot) + 1));
            $this->line("id={$media->id}: basename search — file on public disk: {$correctRel}".($correctRel !== $dbRel ? " (DB had {$dbRel})" : ''));

            if (! $dry) {
                $media->file_url = asset('storage/'.$correctRel);
                $media->save();
            }

            return true;
        }

        $ext = pathinfo($foundAbs, PATHINFO_EXTENSION);
        $newPath = 'work-orders/'.$media->work_order_id.'/repair_'.uniqid('', true).($ext !== '' ? '.'.$ext : '');
        $this->line("id={$media->id}: basename search — copy misplaced file into public: {$foundAbs} -> {$newPath}");

        if ($dry) {
            return true;
        }

        $contents = @file_get_contents($foundAbs);
        if ($contents === false) {
            $this->warn("Could not read: {$foundAbs}");

            return false;
        }

        Storage::disk('public')->put($newPath, $contents);

        $tmpRoot = realpath(storage_path('app/tmp'));
        $legacyRoot = realpath(storage_path('app/work-orders'));
        if ($tmpRoot && $foundReal && str_starts_with($foundReal, $tmpRoot)) {
            @unlink($foundAbs);
        } elseif ($legacyRoot && $foundReal && str_starts_with($foundReal, $legacyRoot)) {
            @unlink($foundAbs);
        }

        $media->file_url = asset('storage/'.$newPath);
        $media->save();

        return true;
    }

    /**
     * Path relative to a storage disk root (e.g. work-orders/1/x.jpg or tmp-folder/file.jpg).
     */
    private function relativePathFromStoredUrl(?string $fileUrl): ?string
    {
        if ($fileUrl === null || $fileUrl === '') {
            return null;
        }

        $fileUrl = trim($fileUrl);
        if (preg_match('#^https?://#i', $fileUrl)) {
            $path = parse_url($fileUrl, PHP_URL_PATH);
        } else {
            $path = $fileUrl;
        }

        if (! is_string($path) || $path === '') {
            return null;
        }

        $path = rawurldecode($path);
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return $path !== '' ? $path : null;
    }

    private function normalizeRelativePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);

        return trim($path, '/');
    }
}
