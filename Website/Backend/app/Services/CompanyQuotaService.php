<?php

namespace App\Services;

use App\Enums\UserRoleEnum;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CompanyQuotaService
{
    /**
     * Super admin may bypass company limits (operational override).
     */
    private function shouldBypassQuota(): bool
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->hasRole(UserRoleEnum::SUPER_ADMIN);
    }

    public function assertCanCreateSite(Company $company): void
    {
        if ($this->shouldBypassQuota()) {
            return;
        }

        $max = $company->max_sites;
        if ($max === null) {
            return;
        }

        $current = $company->sites()->count();
        if ($current >= $max) {
            throw ValidationException::withMessages([
                'company_id' => [__('messages.company.max_sites_reached', ['max' => $max])],
            ]);
        }
    }

    /**
     * @param  int  $countToAdd  Number of assets about to be created (single create or bulk import).
     */
    public function assertCanCreateAssetsForSite(int $siteId, int $countToAdd = 1): void
    {
        if ($countToAdd < 1) {
            return;
        }

        if ($this->shouldBypassQuota()) {
            return;
        }

        $site = Site::query()->find($siteId);
        if (! $site) {
            return;
        }

        $company = Company::query()->find($site->company_id);
        if (! $company) {
            return;
        }

        $max = $company->max_assets;
        if ($max === null) {
            return;
        }

        $current = $this->countAssetsForCompany($company);
        if ($current + $countToAdd > $max) {
            throw ValidationException::withMessages([
                'site_id' => [__('messages.company.max_assets_reached', ['max' => $max, 'current' => $current])],
            ]);
        }
    }

    public function assertCanAddUserToCompany(Company $company, ?User $existingUser = null): void
    {
        if ($this->shouldBypassQuota()) {
            return;
        }

        $max = $company->max_users;
        if ($max === null) {
            return;
        }

        if ($existingUser !== null && $this->userBelongsToCompany($existingUser, $company)) {
            return;
        }

        $current = $this->countUsersForCompany($company);
        if ($current >= $max) {
            throw ValidationException::withMessages([
                'site_id' => [__('messages.company.max_users_reached', ['max' => $max])],
            ]);
        }
    }

    /**
     * Distinct users tied to a company via current_site_id or site_memberships on that company's sites.
     */
    public function countUsersForCompany(Company $company): int
    {
        $siteIds = Site::query()->where('company_id', $company->id)->pluck('id');
        if ($siteIds->isEmpty()) {
            return 0;
        }

        return User::query()
            ->where(function ($q) use ($siteIds) {
                $q->whereIn('current_site_id', $siteIds)
                    ->orWhereHas('assignedSites', fn ($s) => $s->whereIn('sites.id', $siteIds));
            })
            ->pluck('id')
            ->unique()
            ->count();
    }

    public function countAssetsForCompany(Company $company): int
    {
        return Asset::query()
            ->whereHas('site', fn ($q) => $q->where('company_id', $company->id))
            ->count();
    }

    public function userBelongsToCompany(User $user, Company $company): bool
    {
        $siteIds = Site::query()->where('company_id', $company->id)->pluck('id');
        if ($siteIds->isEmpty()) {
            return false;
        }

        if ($user->current_site_id && $siteIds->contains($user->current_site_id)) {
            return true;
        }

        return $user->assignedSites()->whereIn('sites.id', $siteIds)->exists();
    }

    /**
     * Unique company IDs the user is associated with (current site + assigned sites).
     *
     * @return list<int>
     */
    public function companyIdsForUser(User $user): array
    {
        $ids = collect();

        if ($user->current_site_id) {
            $cid = Site::query()->find($user->current_site_id)?->company_id;
            if ($cid !== null) {
                $ids->push((int) $cid);
            }
        }

        $user->loadMissing('assignedSites');
        foreach ($user->assignedSites as $site) {
            if ($site->company_id !== null) {
                $ids->push((int) $site->company_id);
            }
        }

        return $ids->unique()->values()->all();
    }

    /**
     * Before syncing site memberships: ensure adding the user to any *new* company does not exceed max_users.
     *
     * @param  list<int>  $newSiteIds
     */
    public function assertAssignSitesDoesNotExceedUserQuotas(User $user, array $newSiteIds): void
    {
        if ($this->shouldBypassQuota()) {
            return;
        }

        $beforeCompanyIds = $this->companyIdsForUser($user);

        $afterCompanyIds = Site::query()
            ->whereIn('id', $newSiteIds)
            ->pluck('company_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        foreach ($afterCompanyIds as $companyId) {
            if (in_array((int) $companyId, $beforeCompanyIds, true)) {
                continue;
            }

            $company = Company::query()->find($companyId);
            if ($company) {
                $this->assertCanAddUserToCompany($company, $user);
            }
        }
    }
}
