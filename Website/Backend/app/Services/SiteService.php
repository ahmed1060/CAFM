<?php

namespace App\Services;

use App\Enums\SiteStatusEnum;
use App\Models\Company;
use App\Models\Site;
use App\Repositories\SiteRepository;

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

        if (! empty($data['company_id'])) {
            $company = Company::query()->find((int) $data['company_id']);
            if ($company) {
                $this->companyQuotaService->assertCanCreateSite($company);

                // Force-sync: new site always inherits company notification settings.
                $data['notification_settings'] = $this->notificationSettingsService->normalize($company->notification_settings);
            }
        }

        return parent::create($data);
    }


    public function listForRegistration()
    {
        return $this->list(
            withRelations: ['manager'],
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
