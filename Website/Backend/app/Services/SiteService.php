<?php

namespace App\Services;

use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\Company;
use App\Models\Site;
use App\Models\User;
use App\Repositories\SiteRepository;
use Illuminate\Support\Facades\Auth;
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
     * Delete a site (P1-27, DB-04).
     *
     * A normal delete archives the site: it is frozen and hidden, and only the
     * super admin can restore it or delete it for good (see SiteArchiveService).
     * A forced delete is a real database delete and is refused by the database
     * while work orders, assets or buildings still point at the site.
     *
     * @param \App\Models\Site $site
     * @param bool $force_delete
     * @return void
     */
    public function delete($site, bool $force_delete = false)
    {
        if ($force_delete) {
            parent::delete($site, true);

            return;
        }

        app(SiteArchiveService::class)->archive($site, Auth::user());
    }
}
