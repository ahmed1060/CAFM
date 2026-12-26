<?php

namespace App\Services;

use App\Enums\AssetDomainEnum;
use App\Enums\SystemLogAction;
use App\Enums\WorkOrderStatusEnum;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use App\Repositories\AssetRepository;
use App\Support\NumberSequence;
use App\Support\SiteAssetCategories;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AssetService extends BaseService
{
    /**
     * Asset service constructor.
     *
     * @param  \App\Repositories\AssetRepository $assetRepository
     */
    public function __construct(
        private AssetRepository $assetRepository,
        private CorrectiveWorkOrderService $correctiveWorkOrderService,
        private CompanyQuotaService $companyQuotaService,
        private SystemLogService $systemLogService
    ) {
        parent::__construct($assetRepository);
    }

    /**
     * Create a new asset with auto-generated serial number and QR code.
     *
     * @param  array $data
     * @return \App\Models\Asset
     */
    public function create($data, bool $recordSystemLog = true): Asset
    {
        // P1-25 (BE-04): the asset row and its QR link are saved together; the QR image file is
        // written once the transaction commits (a missing file is regenerated on download).
        return DB::transaction(fn () => $this->createAsset($data, $recordSystemLog));
    }

    private function createAsset(array $data, bool $recordSystemLog): Asset
    {
        if (! empty($data['site_id'])) {
            $this->companyQuotaService->assertCanCreateAssetsForSite((int) $data['site_id'], 1);
            SiteAssetCategories::assertOffered(isset($data['category_id']) ? (int) $data['category_id'] : null, [(int) $data['site_id']]);
        }

        // Generate serial number if not provided
        if (empty($data['serial_number'])) {
            $data['serial_number'] = $this->generateSerialNumber(
                $data['category_id'] ?? null,
                $data['site_id'] ?? null
            );
        }

        $data = $this->withAssetCode($data, null);

        /** @var Asset $asset */
        $asset = parent::create($data);

        $this->generateAndSaveQrCode($asset, writeAfterCommit: true);

        $asset = $asset->fresh();
        if ($recordSystemLog) {
            $this->systemLogService->recordForSubject(
                SystemLogAction::ASSET_CREATED,
                $asset,
                null,
                $asset->systemLogSnapshot()
            );
        }

        return $asset;
    }

    /**
     * @param  \App\Models\Asset  $model
     * @return \App\Models\Asset
     */
    public function update($model, array $data)
    {
        // CC-27: only a new category is checked, so an asset keeps the one it already has.
        if (isset($data['category_id']) && (int) $data['category_id'] !== (int) $model->category_id && $model->site_id !== null) {
            SiteAssetCategories::assertOffered((int) $data['category_id'], [(int) $model->site_id]);
        }

        $before = $model->fresh()->systemLogSnapshot();
        $data = $this->withAssetCode($data, $model);
        /** @var Asset $asset */
        $asset = parent::update($model, $data);
        $asset = $asset->fresh();
        [$old, $new] = $this->systemLogService->diffAttributeSnapshots($before, $asset->systemLogSnapshot());
        if ($old !== [] || $new !== []) {
            $this->systemLogService->recordForSubject(
                SystemLogAction::ASSET_UPDATED,
                $asset,
                $old,
                $new
            );
        }

        return $asset;
    }

    /**
     * V7 parts catalog: the Asset ID (asset_code), Industrial assets only, unique per site.
     * A new Industrial asset, or one that becomes Industrial, starts with its serial number when
     * no Asset ID is given (the V7 data has them equal), so the parts file can find it.
     * A Facility asset has none.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function withAssetCode(array $data, ?Asset $model): array
    {
        $domain = (int) ($data['asset_domain'] ?? $model?->asset_domain ?? AssetDomainEnum::FACILITY);
        if ($domain !== AssetDomainEnum::INDUSTRIAL) {
            if (array_key_exists('asset_code', $data) && trim((string) $data['asset_code']) !== '') {
                throw ValidationException::withMessages(['asset_code' => 'Only Industrial assets have an Asset ID.']);
            }
            unset($data['asset_code']);
            if ($model?->asset_code !== null) {
                $data['asset_code'] = null;
            }

            return $data;
        }

        if (array_key_exists('asset_code', $data)) {
            $code = trim((string) $data['asset_code']);
            $data['asset_code'] = $code !== '' ? $code : null;
        } elseif ($model === null || $model->asset_code === null) {
            $serial = (string) ($data['serial_number'] ?? $model?->serial_number ?? '');
            if ($serial !== '' && strlen($serial) <= 100) {
                $data['asset_code'] = $serial;
            }
        }

        $code = $data['asset_code'] ?? null;
        $siteId = $data['site_id'] ?? $model?->site_id;
        if ($code !== null && $siteId !== null && Asset::query()
            ->where('site_id', $siteId)->where('asset_code', $code)
            ->when($model, fn ($q) => $q->whereKeyNot($model->id))
            ->exists()) {
            throw ValidationException::withMessages(['asset_code' => "The Asset ID {$code} is already used by another asset at this site."]);
        }

        return $data;
    }

    /**
     * @param  \App\Models\Asset  $model
     */
    public function delete($model, bool $force_delete = false)
    {
        $before = $model->fresh()->systemLogSnapshot();
        parent::delete($model, $force_delete);
        $this->systemLogService->record(
            SystemLogAction::ASSET_DELETED,
            Asset::class,
            (int) $before['id'],
            $before,
            null
        );
    }

    /**
     * Generate QR code image for asset. Payload is the asset id only (e.g. "1").
     * Saves to public disk and sets asset.qr_code_url.
     *
     * Throws a \RuntimeException when the file cannot be written so callers can
     * decide how to handle the failure (the asset row is never left with a URL
     * that points to a non-existent file).
     *
     * @param  \App\Models\Asset $asset
     * @return void
     *
     * @throws \RuntimeException
     */
    public function generateAndSaveQrCode(Asset $asset, bool $writeAfterCommit = false): void
    {
        $disk = Storage::disk('public');

        // Ensure the target directory exists before writing.
        $disk->makeDirectory('assets/qr');

        $content = (string) $asset->id;
        $fileName = $asset->id . '_' . now()->format('YmdHis') . random_int(100, 999);
        $path = 'assets/qr/' . $fileName . '.png';

        $image = (new Writer(new GDLibRenderer(256, 0)))->writeString($content, 'UTF-8', ErrorCorrectionLevel::M());

        if (empty($image)) {
            throw new \RuntimeException("QR code generation produced an empty image for asset {$asset->id}.");
        }

        // Build the URL using APP_URL + /storage so it is correct in queue workers
        // (asset() can return wrong base URLs when there is no HTTP request context).
        $url = rtrim((string) config('app.url'), '/') . '/storage/' . $path;

        if ($writeAfterCommit) {
            $this->assetRepository->update($asset, ['qr_code_url' => $url]);
            DB::afterCommit(function () use ($disk, $path, $image, $asset) {
                try {
                    $disk->put($path, $image);
                } catch (\Throwable $e) {
                    // The download endpoint regenerates a missing QR file.
                    report($e);
                    Log::warning('Asset QR image could not be written after commit', ['asset_id' => $asset->id]);
                }
            });

            return;
        }

        // Use a throw-enabled write so failure surfaces as an exception rather than
        // silently returning false (the public disk has 'throw' => false by default).
        $written = $disk->put($path, $image);

        if (! $written || ! $disk->exists($path)) {
            throw new \RuntimeException(
                "Failed to write QR code image to disk for asset {$asset->id} (path: {$path}). " .
                'Check storage permissions and available disk space.'
            );
        }

        $this->assetRepository->update($asset, ['qr_code_url' => $url]);
    }

    /**
     * Absolute path to the asset QR PNG on the public disk, regenerating when missing.
     *
     * @throws \RuntimeException
     */
    public function resolveQrCodeDownloadPath(Asset $asset): string
    {
        $asset = $asset->fresh() ?? $asset;
        $disk = Storage::disk('public');

        if (! $this->qrCodeFileExistsOnDisk($asset, $disk)) {
            $this->generateAndSaveQrCode($asset);
            $asset = $asset->fresh() ?? $asset;
        }

        $relativePath = $this->qrCodeUrlToRelativePath((string) $asset->qr_code_url);

        if ($relativePath === null || ! $disk->exists($relativePath)) {
            throw new \RuntimeException("QR code file could not be resolved for asset {$asset->id}.");
        }

        return $disk->path($relativePath);
    }

    /**
     * Suggested download filename for the asset QR PNG.
     */
    public function qrCodeDownloadFilename(Asset $asset): string
    {
        $base = $asset->serial_number ?: ('asset-' . $asset->id);
        $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $base) ?: ('asset-' . $asset->id);

        return $safe . '_qr.png';
    }

    /**
     * @param  \Illuminate\Contracts\Filesystem\Filesystem $disk
     */
    private function qrCodeFileExistsOnDisk(Asset $asset, $disk): bool
    {
        if (empty($asset->qr_code_url)) {
            return false;
        }

        $relativePath = $this->qrCodeUrlToRelativePath((string) $asset->qr_code_url);

        return $relativePath !== null && $disk->exists($relativePath);
    }

    /**
     * Convert a full public-disk URL back to the relative storage path.
     */
    private function qrCodeUrlToRelativePath(string $url): ?string
    {
        $base = rtrim((string) config('app.url'), '/') . '/storage';

        if (str_starts_with($url, $base . '/')) {
            return ltrim(substr($url, strlen($base)), '/');
        }

        $pos = strpos($url, '/storage/');
        if ($pos !== false) {
            return ltrim(substr($url, $pos + strlen('/storage/')), '/');
        }

        return null;
    }

    /**
     * Generate serial number in format: Category-Site-Year-Sequence
     * Example: HVAC-SUEZ-2026-0001
     *
     * @param  int|null $categoryId
     * @param  int|null $siteId
     * @return string
     */
    private function generateSerialNumber(?int $categoryId, ?int $siteId): string
    {
        // Get category code
        $categoryCode = 'UNKNOWN';
        if ($categoryId) {
            $category = AssetCategory::find($categoryId);
            if ($category) {
                $categoryName = is_array($category->name)
                    ? ($category->name['en'] ?? $category->name['ar'] ?? 'UNKNOWN')
                    : $category->name;
                $categoryCode = $this->nameToCode($categoryName);
            }
        }

        // Get site code
        $siteCode = 'UNKNOWN';
        if ($siteId) {
            $site = Site::find($siteId);
            if ($site) {
                $siteName = is_array($site->name)
                    ? ($site->name['en'] ?? $site->name['ar'] ?? 'UNKNOWN')
                    : $site->name;
                $siteCode = $this->nameToCode($siteName);
            }
        }

        // Get current year
        $year = date('Y');

        // Get next sequence number
        $sequence = $this->getNextSequence($categoryCode, $siteCode, $year);

        // Format: Category-Site-Year-Sequence (e.g., HVAC-SUEZ-2026-0001)
        return sprintf('%s-%s-%s-%04d', $categoryCode, $siteCode, $year, $sequence);
    }

    /**
     * Handle technician QR scan: find asset, validate proximity and fetch latest Open PPM work order.
     *
     * @param  \App\Models\User $user
     * @param  array<string, mixed> $data
     * @return array{asset: Asset, work_order: ?WorkOrder, near: bool}
     */
    public function scanQrForTechnician(User $user, array $data): array
    {
        $assetIdentifier = $this->resolveAssetIdentifierFromQrPayload((string) $data['asset_id']);

        /** @var Asset|null $asset */
        $asset = $this->where(function ($query) use ($assetIdentifier) {
            $query->where('id', $assetIdentifier)
                ->orWhere('serial_number', $assetIdentifier);
        });

        if (! $asset) {
            $this->throwValidationException('Asset not found for scanned QR code.');
        }

        // Site membership check — must come before proximity so the user gets
        // the right error when they don't belong to the asset's site at all.
        if (! $user->isSuperAdmin() && $asset->site_id !== null) {
            $allowedSiteIds = $user->getAllowedSiteIds() ?? [];
            if (! in_array((int) $asset->site_id, $allowedSiteIds, true)) {
                $this->throwValidationException('You do not belong to this site.');
            }
        }

        // Proximity: check against the site's coordinates using per-site radius (meters).
        // If the site has no coordinates, or the request provides none, skip the check (near = true).
        $requestLat = $data['latitude'] ?? null;
        $requestLng = $data['longitude'] ?? null;

        $site = $asset->site_id
            ? \App\Models\Site::select('id', 'latitude', 'longitude', 'qr_scan_radius_meters')->find($asset->site_id)
            : null;
        $siteHasCoords = $site && $site->latitude !== null && $site->longitude !== null;
        $requestHasCoords = $requestLat !== null && $requestLng !== null
            && $requestLat !== '' && $requestLng !== '';

        $near = true;
        if ($siteHasCoords && $requestHasCoords) {
            $distanceMeters = $this->calculateDistanceMeters(
                (float) $site->latitude,
                (float) $site->longitude,
                (float) $requestLat,
                (float) $requestLng,
            );

            $radiusMeters = max(1, (int) ($site->qr_scan_radius_meters ?? 100));
            $near = $distanceMeters <= $radiusMeters;

            if (! $near) {
                $this->throwValidationException('You are not near the site location.');
            }
        }

        /** @var WorkOrder|null $workOrder */
        // Prefer an open PPM assigned to this technician; fall back to any open
        // work order (corrective or PPM) assigned to them on this asset.
        $workOrder = WorkOrder::query()
            ->openPpmWorkOrders()
            ->where('asset_id', $asset->id)
            ->where('assigned_to', $user->id)
            ->latest('created_at')
            ->first();

        if (! $workOrder) {
            $workOrder = WorkOrder::query()
                ->where('asset_id', $asset->id)
                ->where('assigned_to', $user->id)
                ->whereNotIn('status', [\App\Enums\WorkOrderStatusEnum::CLOSED])
                ->latest('created_at')
                ->first();
        }

        if ($workOrder && $workOrder->status !== WorkOrderStatusEnum::SUBMITTED) {
            $workOrder = $this->correctiveWorkOrderService->beginWorkFromAssetQrScan($workOrder, (int) $user->id);
        }

        return [
            'asset' => $asset,
            'work_order' => $workOrder,
            'near' => $near,
        ];
    }

    /**
     * QR payload is the asset id (e.g. "1"). Legacy QRs may be JSON {"id":...} or serial; accept both.
     */
    private function resolveAssetIdentifierFromQrPayload(string $payload): string
    {
        $trimmed = trim($payload);
        if ($trimmed === '') {
            return $trimmed;
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded) && array_key_exists('id', $decoded) && $decoded['id'] !== null && $decoded['id'] !== '') {
            return (string) $decoded['id'];
        }

        return $trimmed;
    }

    /**
     * Convert name to code (uppercase, remove spaces and special characters).
     *
     * @param  string $name
     * @return string
     */
    private function nameToCode(string $name): string
    {
        // Remove special characters, keep only alphanumeric and spaces
        $code = preg_replace('/[^a-zA-Z0-9\s]/', '', $name);

        // Convert to uppercase
        $code = strtoupper($code);

        // Remove spaces
        $code = str_replace(' ', '', $code);

        // Limit to reasonable length (e.g., 10 characters)
        return substr($code, 0, 10);
    }

    /**
     * Get next sequence number for the given category-site-year combination.
     *
     * @param  string $categoryCode
     * @param  string $siteCode
     * @param  string $year
     * @return int
     */
    private function getNextSequence(string $categoryCode, string $siteCode, string $year): int
    {
        $pattern = sprintf('%s-%s-%s-', $categoryCode, $siteCode, $year);

        // P1-26 (PERF-04): one counter per category, site and year, taken under a lock, in place
        // of loading every matching asset on each create. The floor includes soft-deleted rows:
        // unique(serial_number) still applies to them.
        return NumberSequence::next(
            'assets:' . $pattern,
            fn (): int => (int) Asset::withTrashed()
                ->where('serial_number', 'like', $pattern . '%')
                ->selectRaw('MAX(CAST(SUBSTRING_INDEX(serial_number, "-", -1) AS UNSIGNED)) as max_seq')
                ->value('max_seq')
        );
    }

    /**
     * Helper: calculate distance between two coordinates in meters (Haversine).
     */
    private function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // meters

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $earthRadius * $angle;
    }
}
