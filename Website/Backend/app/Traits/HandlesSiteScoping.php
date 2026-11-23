<?php

namespace App\Traits;

use Illuminate\Support\Facades\Gate;

trait HandlesSiteScoping
{
    use AuthorizesSiteAccess;

    /**
     * Returns a callback to scope a query by current site.
     * All roles honor optional request site_id (authorized for non–super-admin).
     * Without site_id: super admin = no filter; others = allowed/assigned sites (or current site).
     * Use as the first callback (or merge with others) in service list().
     */
    protected function getSiteScopeCallback(): callable
    {
        $user = request()->user();
        $requestSiteId = request('site_id');

        return function ($query) use ($user, $requestSiteId) {
            if ($user->isSuperAdmin()) {
                if ($requestSiteId !== null && $requestSiteId !== '') {
                    $query->where('site_id', (int) $requestSiteId);
                }

                return;
            }

            if ($requestSiteId !== null && $requestSiteId !== '') {
                Gate::authorize('access-site', (int) $requestSiteId);
                $query->where('site_id', (int) $requestSiteId);

                return;
            }

            if ($user->isCompanyAdmin()) {
                // Company admin: if no site_id filter provided, scope to all sites within the company context.
                $allowedSiteIds = $user->getAllowedSiteIds();
                if (is_array($allowedSiteIds) && $allowedSiteIds !== []) {
                    $query->whereIn('site_id', $allowedSiteIds);
                } elseif ($user->current_site_id !== null) {
                    // Fallback (should be rare): current-site-only.
                    $query->where('site_id', $user->current_site_id);
                }

                return;
            }

            // Non-admin: scope to all assigned sites if multi-site; otherwise current site.
            $allowedSiteIds = $user->getAllowedSiteIds() ?? [];
            if (is_array($allowedSiteIds) && count($allowedSiteIds) > 1) {
                $query->whereIn('site_id', $allowedSiteIds);
            } else {
                $query->where('site_id', $user->current_site_id);
            }
        };
    }

    /**
     * Set site_id for create. Non-admin: from current_site_id. Admin: authorize body site_id (call after validate).
     */
    protected function setSiteIdForCreate(array &$data): void
    {
        $user = request()->user();
        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isCompanyAdmin()) {
            if (! empty($data['site_id'])) {
                Gate::authorize('access-site', (int) $data['site_id']);
            } else {
                $data['site_id'] = $user->current_site_id;
            }

            return;
        }

        if (! $user->isCompanyAdmin()) {
            $data['site_id'] = $user->current_site_id;
        }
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
