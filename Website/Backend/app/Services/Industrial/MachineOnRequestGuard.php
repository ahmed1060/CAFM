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

    /** work_orders.machine_source */
    public const SOURCE_SCANNED = 1;
    public const SOURCE_PICKED = 2;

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
     * Merge decision #10 (owner, Dec 22): Phase 1 (P1-10) now checks the asset against the site on
     * corrective create and update, so those calls are gone. This check stays, permanently, for the
     * staff machine correction (RequestMachineController), which Phase 1 does not cover.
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

    /**
     * Decision M2: on a site with "Require machine scan", a Hard-service request needs its machine
     * scanned (a valid scan token from GET /assets/lookup). Staff may pick it from the list instead
     * when the sticker is damaged, with a note. Sets machine_source (1 scanned, 2 picked) and
     * machine_note on $data.
     *
     * Merge (P1-31 landed): "Hard-service" is the department's Soft/Hard class.
     *
     * @param  array<string, mixed>  $data  the request's data, with site_id, department_id, asset_id
     *
     * @throws ValidationException
     */
    public function applyScanRule(array &$data, User $user, ?string $scanToken, ?string $note): void
    {
        $assetId = isset($data['asset_id']) && $data['asset_id'] !== '' ? (int) $data['asset_id'] : null;
        $note = $note !== null ? trim($note) : '';
        $note = $note === '' ? null : mb_substr($note, 0, 255);

        $scanned = $assetId !== null && $this->scanTokenValid($scanToken, $assetId, $user);
        $data['machine_source'] = $assetId === null ? null : ($scanned ? self::SOURCE_SCANNED : self::SOURCE_PICKED);
        $data['machine_note'] = $assetId === null ? null : $note;

        if (! $this->scanRequired($data)) {
            return;
        }

        if ($assetId === null) {
            throw ValidationException::withMessages([
                'asset_id' => 'This site requires the machine: scan its QR sticker.',
            ]);
        }

        if ($scanned) {
            return;
        }

        if (! $this->isStaff($user)) {
            throw ValidationException::withMessages([
                'scan_token' => 'This site requires scanning the machine\'s QR sticker; picking it from the list is not enough.',
            ]);
        }

        if ($note === null) {
            throw ValidationException::withMessages([
                'machine_note' => 'The machine was picked from the list: say why it wasn\'t scanned (for example a damaged sticker).',
            ]);
        }
    }

    /**
     * Machine scan required for this request (decision #14, owner Dec 22): the site's setting is on,
     * the request's department is Hard, and the machine is an Industrial asset. A Facility asset, or a
     * request with no machine (its domain is not known until sites carry one), is never held to it.
     */
    public function scanRequired(array $data): bool
    {
        if (empty($data['site_id'])) {
            return false;
        }

        $required = (bool) \App\Models\Site::query()->whereKey((int) $data['site_id'])->value('require_machine_scan');
        if (! $required) {
            return false;
        }

        $assetId = isset($data['asset_id']) && $data['asset_id'] !== '' ? (int) $data['asset_id'] : null;
        $industrial = $assetId !== null && (int) \App\Models\Asset::query()->whereKey($assetId)->value('asset_domain') === \App\Enums\AssetDomainEnum::INDUSTRIAL;

        $hard = ! empty($data['department_id'])
            && (int) \App\Models\Department::query()->whereKey((int) $data['department_id'])->value('service_class') === \App\Enums\ServiceClassEnum::HARD;

        return $industrial && $hard;
    }

    /**
     * Owner, 24 Dec 2026 (M1 on V7, IC-11): a client user may put only an Industrial machine on a
     * request. Facility requests stay as in V2, where the client picks no asset (PR 101). Staff
     * are unchanged and may pick any asset at the site.
     */
    public function industrialOnly(User $user): bool
    {
        return $user->hasRole(\App\Enums\UserRoleEnum::CLIENT_USER);
    }

    /**
     * The asset a client user sends on a request must be Industrial (IC-11).
     *
     * @throws ValidationException
     */
    public function assertClientMayPick(mixed $assetId, User $user): void
    {
        if ($assetId === null || $assetId === '' || ! $this->industrialOnly($user)) {
            return;
        }

        $industrial = (int) Asset::query()->whereKey((int) $assetId)->value('asset_domain') === \App\Enums\AssetDomainEnum::INDUSTRIAL;
        if (! $industrial) {
            throw ValidationException::withMessages([
                'asset_id' => 'A client can put only an Industrial machine on a request.',
            ]);
        }
    }

    /** Staff may pick the machine from the list on a scan-only site (damaged sticker), with a note. */
    public function isStaff(User $user): bool
    {
        return $user->hasAnyRole([
            \App\Enums\UserRoleEnum::SUPER_ADMIN,
            \App\Enums\UserRoleEnum::ADMIN,
            \App\Enums\UserRoleEnum::SITE_MANAGER,
            \App\Enums\UserRoleEnum::SUPERVISOR,
        ]);
    }

    private function sign(int $assetId, int $userId, int $expires): string
    {
        return hash_hmac('sha256', "asset-scan|{$assetId}|{$userId}|{$expires}", (string) config('app.key'));
    }
}
