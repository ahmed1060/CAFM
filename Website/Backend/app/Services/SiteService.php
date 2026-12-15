<?php

namespace App\Services;

use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Repositories\SiteRepository;
use Illuminate\Support\Facades\DB;

class SiteService extends BaseService
{
    /**
     * Site service constructor.
     *
     * @param  \App\Repositories\SiteRepository $siteRepository
     */
    public function __construct(
        private SiteRepository $siteRepository,
        private CompanyQuotaService $companyQuotaService,
        private NotificationSettingsService $notificationSettingsService,
    ) {
        parent::__construct($siteRepository);
    }

    /**
     * Create site and enforce company max_sites.
     *
     * @param  array<string, mixed>  $data
     */
    public function create($data)
    {
        if (! isset($data['status']) || $data['status'] === null || $data['status'] === '') {
            $data['status'] = SiteStatusEnum::PENDING_ONBOARDING;
        }

        return DB::transaction(function () use ($data) {
            $company = empty($data['company_id']) ? null : Company::query()->lockForUpdate()->find((int) $data['company_id']);
            if ($company) {
                $this->companyQuotaService->assertCanCreateSite($company);

                // Force-sync: new site always inherits company notification settings.
                $data['notification_settings'] = $this->notificationSettingsService->normalize($company->notification_settings);
            }

            $site = parent::create($data);

            if ($company) {
                $this->enrollCompanyAdmins($site);
            }

            return $site;
        });
    }

    private function enrollCompanyAdmins(Site $site): void
    {
        $companyId = $site->company_id;
        $sameCompany = fn ($query) => $query->where('sites.company_id', $companyId);
        $otherCompany = fn ($query) => $query->where('sites.company_id', '!=', $companyId);

        $admins = User::query()->whereHas('roles', fn ($query) => $query->where('name', UserRoleEnum::ADMIN))
            ->where(function ($query) use ($companyId, $sameCompany, $otherCompany) {
                $query->where('company_id', $companyId)
                    ->orWhere(function ($legacy) use ($sameCompany, $otherCompany) {
                        $legacy->whereNull('company_id')
                            ->where(function ($affiliation) use ($sameCompany) {
                                $affiliation->whereHas('currentSiteById', $sameCompany)
                                    ->orWhereHas('assignedSites', $sameCompany);
                            })
                            ->whereDoesntHave('currentSiteById', $otherCompany)
                            ->whereDoesntHave('assignedSites', $otherCompany);
                    });
            })
            ->lockForUpdate();

        foreach ($admins->lazyById() as $admin) {
            $admin->assignedSites()->attach($site->id, ['joined_at' => now()]);
        }
    }

    public function listForRegistration()
    {
        // SEC-15: no manager names on this unauthenticated list.
        return $this->list(
            orderBy: 'id',
            orderType: 'asc',
            callback: fn ($query) => $query->where('status', SiteStatusEnum::ACTIVE)
        );
    }

    /**
     * Assign a site manager to a site.
     *
     * @param \App\Models\Site $site
     * @param int $siteManagerId
     * @return \App\Models\Site
     */
    public function assignSiteManager(Site $site, int $siteManagerId): Site
    {
        // Update the site with the new manager
        $site->update(['site_manager_id' => $siteManagerId]);

        return $site->fresh(['manager']);
    }

    /**
     * Delete a site.
     * When a site is deleted:
     * - All users' site_id will be set to null (handled by database foreign key constraint)
     * - The site_manager_id will remain as is (it's a reference to users table, not sites)
     *
     * @param \App\Models\Site $site
     * @param bool $force_delete
     * @return void
     */
    public function delete($site, bool $force_delete = false)
    {
        // Note: Users' site_id will automatically be set to null due to nullOnDelete()
        // in the migration. No need to manually update users.

        parent::delete($site, $force_delete);
    }
}
