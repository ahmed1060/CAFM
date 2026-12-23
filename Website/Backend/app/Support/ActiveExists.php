<?php

namespace App\Support;

use App\Enums\AssetDomainEnum;
use App\Enums\AssetStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class ActiveExists
{
    public static function site(?int $companyId = null): Exists
    {
        $rule = self::record('sites')->where('status', SiteStatusEnum::ACTIVE);

        if ($companyId !== null) {
            $rule->where('company_id', $companyId);
        }

        return $rule;
    }

    public static function asset(?int $siteId): Exists
    {
        return self::record('assets')
            ->whereIn('status', [AssetStatusEnum::OPERATIONAL, AssetStatusEnum::CRITICAL])
            ->where('site_id', $siteId);
    }

    /**
     * The asset on a corrective request. Facility: Operational or Critical, as in Phase 1.
     * Industrial: any status, as a machine under maintenance or offline may still get a request;
     * the form warns about open work instead (merge decision, Dec 22).
     */
    public static function requestAsset(?int $siteId): Exists
    {
        return self::record('assets')
            ->where('site_id', $siteId)
            ->where(fn ($q) => $q
                ->where(fn ($f) => $f
                    ->where(fn ($d) => $d->whereNull('asset_domain')->orWhere('asset_domain', '!=', AssetDomainEnum::INDUSTRIAL))
                    ->whereIn('status', [AssetStatusEnum::OPERATIONAL, AssetStatusEnum::CRITICAL]))
                ->orWhere('asset_domain', AssetDomainEnum::INDUSTRIAL));
    }

    public static function technician(?int $siteId): Exists
    {
        return self::userWithRole(UserRoleEnum::TECHNICIAN, function (EloquentBuilder $users) use ($siteId) {
            if ($siteId === null) {
                $users->whereIn('users.id', []);

                return;
            }

            $users->where('users.current_site_id', $siteId)
                ->orWhereHas('assignedSites', fn ($sites) => $sites->whereKey($siteId));
        });
    }

    public static function siteManager(int $companyId): Exists
    {
        $companySite = fn ($sites) => $sites->where('sites.company_id', $companyId);

        // P1-35 (FRM-06): a site manager of this company, by their company or by a site of it.
        // A brand-new company has no sites yet, so the company column alone must be enough.
        return self::userWithRole(UserRoleEnum::SITE_MANAGER, fn (EloquentBuilder $users) => $users
            ->where('users.company_id', $companyId)
            ->orWhereHas('currentSiteById', $companySite)
            ->orWhereHas('assignedSites', $companySite));
    }

    /**
     * P1-30 (D2): an active department of one of these companies. Null means any company
     * (only for a super admin acting with no company in view); an empty list matches nothing.
     *
     * @param  int|list<int>|null  $companyIds
     */
    public static function department(int|array|null $companyIds): Exists
    {
        $rule = self::record('departments')->where('active', true);

        if ($companyIds === null) {
            return $rule;
        }

        $ids = array_values(array_map('intval', (array) $companyIds));

        return $ids === []
            ? $rule->where(fn ($query) => $query->whereRaw('0 = 1'))
            : $rule->whereIn('company_id', $ids);
    }

    /**
     * P1-31 (D1a): an active department of the site's company that the site offers.
     * With no site, nothing matches.
     */
    public static function departmentAtSite(?int $siteId): Exists
    {
        if ($siteId === null) {
            return self::record('departments')->where(fn ($query) => $query->whereRaw('0 = 1'));
        }

        return self::record('departments')
            ->where('active', true)
            ->where(fn ($query) => $query->whereExists(fn ($offer) => $offer
                ->from('department_site')
                ->join('sites', 'sites.id', '=', 'department_site.site_id')
                ->whereColumn('department_site.department_id', 'departments.id')
                ->whereColumn('sites.company_id', 'departments.company_id')
                ->where('department_site.site_id', $siteId)));
    }

    /**
     * P1-31 (D1): an active category of this department. With no department, nothing matches.
     */
    public static function departmentCategory(?int $departmentId): Exists
    {
        return self::record('department_categories')
            ->where('active', true)
            ->where('department_id', $departmentId ?? 0);
    }

    /**
     * P1-33 (plan 1.E step 8): a record that is still in use: not deleted and, for a site,
     * not archived. Used for the write-path ids that have no stricter rule of their own;
     * tenant and site checks stay in the request or the controller.
     */
    public static function live(string $table): Exists
    {
        $rule = Rule::exists($table, 'id');

        if (self::hasColumn($table, 'deleted_at')) {
            $rule->withoutTrashed();
        }

        if ($table === 'sites') {
            $rule->whereNull('archived_at');
        }

        return $rule;
    }

    private static function record(string $table): Exists
    {
        return Rule::exists($table, 'id')->withoutTrashed();
    }

    /** @var array<string, bool> */
    private static array $columns = [];

    private static function hasColumn(string $table, string $column): bool
    {
        return self::$columns[$table . '.' . $column] ??= Schema::hasColumn($table, $column);
    }

    private static function userWithRole(string $role, Closure $scope): Exists
    {
        $eligibleUsers = User::query()
            ->whereHas('roles', fn ($roles) => $roles->where('name', $role))
            ->where($scope)
            ->select('users.id');

        return self::record('users')
            ->where('status', UserStatusEnum::ACTIVE)
            ->where(fn (Builder $users) => $users->whereIn('users.id', $eligibleUsers));
    }
}
