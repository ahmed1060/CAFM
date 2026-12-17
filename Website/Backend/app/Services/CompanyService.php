<?php

namespace App\Services;

use App\Repositories\CompanyRepository;
use App\Support\MaintenanceDepartment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CompanyService extends BaseService
{
    /**
     * Company service constructor.
     *
     * @param  \App\Repositories\CompanyRepository $companyRepository
     */
    public function __construct(
        private CompanyRepository $companyRepository,
        private NotificationSettingsService $notificationSettingsService,
    ) {
        parent::__construct($companyRepository);
    }

    /**
     * Get assets and users counts per company.
     *
     * @param  iterable $companies
     * @return array ['assets' => [], 'users' => []]
     */
    public function getCountsPerCompany(iterable $companies): array
    {
        $companies = collect($companies);
        $companyIds = $companies->pluck('id');

        // Get assets count per company
        $assetsCounts = \App\Models\Asset::selectRaw('sites.company_id, count(*) as count')
            ->join('sites', 'assets.site_id', '=', 'sites.id')
            ->whereIn('sites.company_id', $companyIds)
            ->groupBy('sites.company_id')
            ->pluck('count', 'company_id')
            ->toArray();

        // Get users count per company (from current_site_id or assignedSites, with deduplication)
        $usersFromCurrentSite = collect();
        if (Schema::hasColumn('users', 'current_site_id')) {
            $usersFromCurrentSite = \App\Models\User::selectRaw('sites.company_id, users.id')
                ->join('sites', 'users.current_site_id', '=', 'sites.id')
                ->whereIn('sites.company_id', $companyIds)
                ->distinct()
                ->get();
        }

        $usersFromAssigned = \App\Models\User::selectRaw('sites.company_id, users.id')
            ->join('site_memberships', 'users.id', '=', 'site_memberships.user_id')
            ->join('sites', 'site_memberships.site_id', '=', 'sites.id')
            ->whereIn('sites.company_id', $companyIds)
            ->distinct()
            ->get();

        // Merge and deduplicate by user id
        $allUsers = $usersFromCurrentSite->merge($usersFromAssigned)->unique('id');

        $usersCounts = $allUsers->groupBy('company_id')
            ->map(fn ($group) => $group->count())
            ->toArray();

        return [
            'assets' => $assetsCounts,
            'users' => $usersCounts,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create($data)
    {
        // P1-25 (BE-04): the company and its sites' notification settings change together.
        return DB::transaction(function () use ($data) {
            $company = parent::create($data);

            // P1-30 (D2): every company starts with its own Maintenance department, so requests
            // with no department and the company's first staff have one to use.
            MaintenanceDepartment::id((int) $company->id);

            if (array_key_exists('notification_settings', $data)) {
                $company->update([
                    'notification_settings' => $this->notificationSettingsService->normalize(
                        is_array($data['notification_settings']) ? $data['notification_settings'] : null
                    ),
                ]);
                $company = $company->fresh();
                $this->notificationSettingsService->applyCompanyToSites($company);
            }

            return $company;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update($model, array $data)
    {
        // P1-25 (BE-04): the company and its sites' notification settings change together.
        return DB::transaction(function () use ($model, $data) {
            $company = parent::update($model, $data);

            if (array_key_exists('notification_settings', $data)) {
                $company->update([
                    'notification_settings' => $this->notificationSettingsService->normalize(
                        is_array($data['notification_settings']) ? $data['notification_settings'] : null
                    ),
                ]);
                $company = $company->fresh();
                $this->notificationSettingsService->applyCompanyToSites($company);
            }

            return $company;
        });
    }
}
