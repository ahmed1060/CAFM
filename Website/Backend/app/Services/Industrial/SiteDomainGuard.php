<?php

namespace App\Services\Industrial;

use App\Enums\AssetDomainEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\SiteDomainEnum;
use App\Models\Asset;
use App\Models\Department;
use App\Models\Site;
use Illuminate\Validation\ValidationException;

/**
 * Owner decisions (Dec 22) on the site domain (Facility / Industrial / Both):
 * - A site gets its domain when it is created; none given means Facility.
 * - An Industrial asset can't be on a Facility-only site, and a site that holds one can't be
 *   switched to Facility-only.
 * - #11: a request's domain comes from its asset, otherwise from its site; only a Both site with
 *   no asset asks for it. On a Hard department an Industrial request needs its asset; a Facility
 *   request stays as in v2 (asset optional).
 *
 * Every refusal is a 422 with the field that caused it.
 */
class SiteDomainGuard
{
    /** @param  array<string, mixed>  $data  site create data, changed in place */
    public function prepareCreate(array &$data): void
    {
        if (! isset($data['site_domain']) || $data['site_domain'] === '') {
            $data['site_domain'] = SiteDomainEnum::DEFAULT;
        }
        $data['site_domain'] = (int) $data['site_domain'];
    }

    /**
     * @param  array<string, mixed>  $data  site update data, changed in place
     *
     * @throws ValidationException
     */
    public function prepareUpdate(Site $site, array &$data): void
    {
        if (! array_key_exists('site_domain', $data)) {
            return;
        }
        if ($data['site_domain'] === null || $data['site_domain'] === '') {
            unset($data['site_domain']);

            return;
        }

        $domain = (int) $data['site_domain'];
        $data['site_domain'] = $domain;

        if ($domain === SiteDomainEnum::FACILITY && $this->hasIndustrialAssets((int) $site->id)) {
            throw ValidationException::withMessages([
                'site_domain' => 'This site has Industrial assets. Move or delete them, or keep Industrial in the site domain.',
            ]);
        }
    }

    public function siteDomain(?int $siteId): int
    {
        if ($siteId === null) {
            return SiteDomainEnum::DEFAULT;
        }

        return (int) (Site::query()->withoutGlobalScopes()->whereKey($siteId)->value('site_domain') ?? SiteDomainEnum::DEFAULT);
    }

    /**
     * An Industrial asset needs a site that takes Industrial work. A Facility asset fits every site.
     *
     * @return array<string, string> errors
     */
    public function assetErrors(int $assetDomain, ?int $siteId): array
    {
        if ($siteId === null || SiteDomainEnum::allowsAsset($this->siteDomain($siteId), $assetDomain)) {
            return [];
        }

        return ['asset_domain' => 'This site is Facility only, so it can\'t have an Industrial asset. Change the site domain first.'];
    }

    /**
     * Set request_domain on a request's data, and check that an Industrial request on a Hard
     * department has its asset. $chosen is the person's choice on a Both site with no asset.
     *
     * @param  array<string, mixed>  $data  with site_id, department_id, asset_id; changed in place
     *
     * @throws ValidationException
     */
    public function applyToRequest(array &$data, mixed $chosen): void
    {
        $assetId = isset($data['asset_id']) && $data['asset_id'] !== '' ? (int) $data['asset_id'] : null;
        $siteId = isset($data['site_id']) && $data['site_id'] !== '' ? (int) $data['site_id'] : null;

        $domain = $assetId !== null
            ? (int) (Asset::query()->whereKey($assetId)->value('asset_domain') ?? AssetDomainEnum::FACILITY)
            : SiteDomainEnum::requestDomain($this->siteDomain($siteId));

        if ($domain === null) {
            $chosen = ($chosen === null || $chosen === '') ? null : (int) $chosen;
            if (! in_array($chosen, AssetDomainEnum::all(), true)) {
                throw ValidationException::withMessages([
                    'request_domain' => 'This site has Facility and Industrial work: choose which this request is, or choose the asset.',
                ]);
            }
            $domain = $chosen;
        }

        $data['request_domain'] = $domain;

        if ($domain === AssetDomainEnum::INDUSTRIAL && $assetId === null && $this->isHard($data['department_id'] ?? null)) {
            throw ValidationException::withMessages([
                'asset_id' => 'An Industrial request for this department needs its machine: choose or scan it.',
            ]);
        }
    }

    private function isHard(mixed $departmentId): bool
    {
        return $departmentId !== null && $departmentId !== ''
            && (int) Department::query()->whereKey((int) $departmentId)->value('service_class') === ServiceClassEnum::HARD;
    }

    private function hasIndustrialAssets(int $siteId): bool
    {
        return Asset::query()->where('site_id', $siteId)->where('asset_domain', AssetDomainEnum::INDUSTRIAL)->exists();
    }
}
