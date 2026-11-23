<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class RegenerateAssetQrCodes extends Command
{
    protected $signature = 'assets:regenerate-qr-codes
                            {--site=      : Only process assets for the given site ID}
                            {--id=        : Only process a single asset by ID}
                            {--missing    : Only regenerate assets whose QR file does not exist on disk (default behaviour)}
                            {--force      : Regenerate ALL assets even when a valid QR file already exists}
                            {--dry-run    : List affected assets without making any changes}
                            {--chunk=200  : Number of assets processed per chunk}';

    protected $description = 'Regenerate QR code images for assets. By default only fixes assets whose QR file is missing or whose URL is empty.';

    public function handle(AssetService $assetService): int
    {
        $siteId = $this->option('site') ? (int) $this->option('site') : null;
        $assetId = $this->option('id') ? (int) $this->option('id') : null;
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');
        $chunk = max(1, (int) $this->option('chunk'));

        $disk = Storage::disk('public');

        $query = Asset::query()->orderBy('id');

        if ($assetId) {
            $query->where('id', $assetId);
        }

        if ($siteId) {
            $query->where('site_id', $siteId);
        }

        $total = $query->count();

        if ($total === 0) {
            $this->warn('No assets matched the given filters.');

            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("[DRY-RUN] Would inspect {$total} asset(s). No files will be written.");
        } else {
            $this->info("Inspecting {$total} asset(s)…");
        }

        $bar = $this->output->createProgressBar($total);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% — %message%');
        $bar->setMessage('starting…');
        $bar->start();

        $regenerated = 0;
        $skipped = 0;
        $failed = 0;

        $query->chunkById($chunk, function ($assets) use (
            $assetService,
            $disk,
            $force,
            $dryRun,
            $bar,
            &$regenerated,
            &$skipped,
            &$failed
        ) {
            foreach ($assets as $asset) {
                $bar->setMessage("asset #{$asset->id}");

                $needsRegen = $force || $this->qrFileMissing($asset, $disk);

                if (! $needsRegen) {
                    $skipped++;
                    $bar->advance();

                    continue;
                }

                if ($dryRun) {
                    $reason = empty($asset->qr_code_url) ? 'no URL stored' : 'file missing on disk';
                    $this->newLine();
                    $this->line("  [DRY-RUN] Would regenerate asset #{$asset->id} ({$reason})");
                    $regenerated++;
                    $bar->advance();

                    continue;
                }

                try {
                    // Delete the old file if the URL points to one on the public disk.
                    $this->deleteOldQrFile($asset, $disk);

                    $assetService->generateAndSaveQrCode($asset);
                    $regenerated++;
                } catch (\Throwable $e) {
                    $failed++;
                    $this->newLine();
                    $this->error("  Asset #{$asset->id} failed: {$e->getMessage()}");
                }

                $bar->advance();
            }
        });

        $bar->setMessage('done');
        $bar->finish();
        $this->newLine(2);

        if ($dryRun) {
            $this->info("DRY-RUN complete. Would regenerate: {$regenerated}, would skip: {$skipped}.");

            return self::SUCCESS;
        }

        $this->info("Regenerated: {$regenerated} | Skipped (already OK): {$skipped} | Failed: {$failed}");

        if ($failed > 0) {
            $this->warn('Some assets could not be regenerated. Check the errors above and verify storage permissions / disk space.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Returns true when the asset needs a new QR image:
     *  - qr_code_url is empty/null, OR
     *  - the referenced file does not exist on the public disk.
     */
    private function qrFileMissing(Asset $asset, \Illuminate\Contracts\Filesystem\Filesystem $disk): bool
    {
        if (empty($asset->qr_code_url)) {
            return true;
        }

        $relativePath = $this->urlToRelativePath((string) $asset->qr_code_url);

        return $relativePath === null || ! $disk->exists($relativePath);
    }

    /**
     * Convert a full public-disk URL back to the relative storage path.
     * e.g. "https://api.hemaiah.app/storage/assets/qr/1_20260416120000123.png"
     *      → "assets/qr/1_20260416120000123.png"
     */
    private function urlToRelativePath(string $url): ?string
    {
        // Primary: match against APP_URL/storage base.
        $base = rtrim((string) config('app.url'), '/') . '/storage';

        if (str_starts_with($url, $base . '/')) {
            return ltrim(substr($url, strlen($base)), '/');
        }

        // Fallback: strip any "/storage/" segment regardless of hostname.
        $pos = strpos($url, '/storage/');
        if ($pos !== false) {
            return ltrim(substr($url, $pos + strlen('/storage/')), '/');
        }

        return null;
    }

    /**
     * Delete the old QR file from the public disk if it can be resolved.
     */
    private function deleteOldQrFile(Asset $asset, \Illuminate\Contracts\Filesystem\Filesystem $disk): void
    {
        if (empty($asset->qr_code_url)) {
            return;
        }

        $relative = $this->urlToRelativePath((string) $asset->qr_code_url);

        if ($relative && $disk->exists($relative)) {
            $disk->delete($relative);
        }
    }
}
