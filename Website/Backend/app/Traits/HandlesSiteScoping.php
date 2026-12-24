<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

trait HandlesSiteScoping
{
    use AuthorizesSiteAccess;

    /**
     * Returns a callback to scope a query by current site.
     * All roles honor optional request site_id (authorized for non–super-admin).
     * Without site_id: super admin = no filter; others = allowed/assigned sites (or current site).
     * Use as the first callback (or merge with others) in service list().
     */
    protected function getSiteScopeCallback(?string $parentRelation = null): callable
    {
        $user = request()->user();
        $requestSiteId = request('site_id');

        $scope = function (Builder $query) use ($user, $requestSiteId) {
            if ($requestSiteId !== null && $requestSiteId !== '') {
                Gate::authorize('access-site', (int) $requestSiteId);
                $query->where('site_id', (int) $requestSiteId);

                return;
            }

            if (! $user->isSuperAdmin()) {
                $query->whereIn('site_id', $user->getAllowedSiteIds() ?? []);
            }
        };

        return $parentRelation === null
            ? $scope
            : fn (Builder $query) => $query->whereHas($parentRelation, $scope);
    }

    /**
     * P1-33: the same scope for checklists, which are offered at one or more sites
     * (checklist_site). A checklist with no site shows to the super admin only.
     */
    protected function getChecklistSiteScopeCallback(?string $parentRelation = null): callable
    {
        $user = request()->user();
        $requestSiteId = request('site_id');

        $scope = function (Builder $query) use ($user, $requestSiteId) {
            if ($requestSiteId !== null && $requestSiteId !== '') {
                Gate::authorize('access-site', (int) $requestSiteId);
                $query->whereHas('sites', fn (Builder $sites) => $sites->where('sites.id', (int) $requestSiteId));

                return;
            }

            if (! $user->isSuperAdmin()) {
                $allowed = $user->getAllowedSiteIds() ?? [];
                $query->whereHas('sites', fn (Builder $sites) => $sites->whereIn('sites.id', $allowed));
            }
        };

        return $parentRelation === null
            ? $scope
            : fn (Builder $query) => $query->whereHas($parentRelation, $scope);
    }

    protected function resolveAuthorizedSiteId(?int $requestedSiteId): ?int
    {
        $user = request()->user();
        $siteId = $requestedSiteId ?? $user->current_site_id;

        if ($siteId !== null) {
            Gate::authorize('access-site', (int) $siteId);

            return (int) $siteId;
        }

        if (! $user->isSuperAdmin()) {
            throw ValidationException::withMessages(['site_id' => 'Select a site.']);
        }

        return null;
    }

    /**
     * CC-27: the site an Excel template is for: site_id when sent, or the user's current site.
     * Null lists every asset category.
     */
    protected function siteIdForTemplate(Request $request): ?int
    {
        if (! $request->filled('site_id') && $request->user()?->current_site_id === null) {
            return null;
        }

        return $this->resolveAuthorizedSiteId($request->filled('site_id') ? $request->integer('site_id') : null);
    }

    protected function authorizeDestinationSite(array $data): void
    {
        if (array_key_exists('site_id', $data)) {
            Gate::authorize('access-site', (int) $data['site_id']);
        }
    }

    /**
     * Set site_id for create (call after validate). The site the user picked on screen is
     * used when they may access it (403 otherwise); with no site sent, their current site
     * is used (FRM-10). Super admins keep what they sent.
     */
    protected function setSiteIdForCreate(array &$data): void
    {
        $user = request()->user();
        if ($user->isSuperAdmin()) {
            return;
        }

        $requestedSiteId = isset($data['site_id']) && $data['site_id'] !== '' ? (int) $data['site_id'] : null;
        $data['site_id'] = $this->resolveAuthorizedSiteId($requestedSiteId);
    }

    /**
     * Merge the site scope callback with an optional extra callback (e.g. tab, company filter).
     * The site callback is applied first, then the extra.
     */
    protected function mergeWithSiteScopeCallback(?callable $extra = null): ?callable
    {
        $siteCallback = $this->getSiteScopeCallback();
        if ($extra === null) {
            return $siteCallback;
        }

        return function ($query) use ($siteCallback, $extra) {
            $siteCallback($query);
            $extra($query);
        };
    }
}
