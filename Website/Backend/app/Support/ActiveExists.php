<?php

namespace App\Support;

use App\Enums\AssetStatusEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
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

        return self::userWithRole(UserRoleEnum::SITE_MANAGER, fn (EloquentBuilder $users) => $users
            ->whereHas('currentSiteById', $companySite)
            ->orWhereHas('assignedSites', $companySite));
    }

    public static function department(): Exists
    {
        // Departments are shared until P1-30 adds company ownership.
        return self::record('departments')->where('active', true);
    }

    private static function record(string $table): Exists
    {
        return Rule::exists($table, 'id')->withoutTrashed();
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
