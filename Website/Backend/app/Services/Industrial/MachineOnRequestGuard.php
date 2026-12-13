<?php

namespace App\Services\Industrial;

use App\Enums\IndustrialLevelEnum;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial, S2 (fix plan 2.C step 2, decisions M1 and M2): the machine on a request.
 */
class MachineOnRequestGuard
{
    /** How long a scan stays valid for the request form, in seconds. */
    public const SCAN_TOKEN_TTL = 900;

    /**
     * What the machine picker and the QR lookup return for one asset.
     *
     * @return array<string, mixed>
     */
    public function brief(Asset $asset): array
    {
        $level = $asset->industrial_level !== null ? (int) $asset->industrial_level : null;
        $machine = null;
        if ($level !== null && $level !== IndustrialLevelEnum::MACHINE && $asset->parent) {
            $machine = (int) $asset->parent->industrial_level === IndustrialLevelEnum::MACHINE
                ? $asset->parent
                : $asset->parent->parent;
        }

        return [
            'id' => $asset->id,
            'serial_number' => $asset->serial_number,
            'name' => $asset->getTranslations('name'),
            'asset_domain' => (int) ($asset->asset_domain ?? 1),
            'industrial_level' => $level,
            'machine' => $machine ? [
                'id' => $machine->id,
                'serial_number' => $machine->serial_number,
                'name' => $machine->getTranslations('name'),
            ] : null,
        ];
    }

    /**
     * A token that proves this user scanned this asset's sticker in the last few minutes.
     * Format: "<expires>.<hmac>", signed with the app key.
     */
    public function scanToken(Asset $asset, User $user): string
    {
        $expires = now()->addSeconds(self::SCAN_TOKEN_TTL)->getTimestamp();

        return $expires.'.'.$this->sign((int) $asset->id, (int) $user->id, $expires);
    }

    public function scanTokenValid(?string $token, int $assetId, User $user): bool
    {
        if (! $token || ! str_contains($token, '.')) {
            return false;
        }
        [$expires, $mac] = explode('.', $token, 2);
        if (! ctype_digit($expires) || (int) $expires < now()->getTimestamp()) {
            return false;
        }

        return hash_equals($this->sign($assetId, (int) $user->id, (int) $expires), $mac);
    }

    /**
     * The machine on a request must be at the request's site.
     *
     * V7-TEMP(P1-10): Phase 1 resolves the site before validation and checks the asset against it
     * for every endpoint (WO-09). When P1-10 is merged in, this check goes.
     *
     * @throws ValidationException
     */
    public function assertAtSite(mixed $assetId, ?int $siteId): void
    {
        if ($assetId === null || $assetId === '' || $siteId === null) {
            return;
        }

        $atSite = Asset::query()->whereKey((int) $assetId)->where('site_id', $siteId)->exists();
        if (! $atSite) {
            throw ValidationException::withMessages([
                'asset_id' => 'The machine must be at the request\'s site.',
            ]);
        }
    }

    private function sign(int $assetId, int $userId, int $expires): string
    {
        return hash_hmac('sha256', "asset-scan|{$assetId}|{$userId}|{$expires}", (string) config('app.key'));
    }
}
