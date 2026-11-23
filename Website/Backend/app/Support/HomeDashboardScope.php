<?php

namespace App\Support;

use App\Models\Site;
use App\Models\User;
use Illuminate\Http\Request;

class HomeDashboardScope
{
    /**
     * @return array{
     *   company_id: int|null,
     *   site_id: int|null,
     *   site_ids: array<int>,
     * }
     */
    public static function resolve(Request $request, User $user): array
    {
        $requestedCompanyId = $request->filled('company_id') ? (int) $request->input('company_id') : null;
        $requestedSiteId = $request->filled('site_id') ? (int) $request->input('site_id') : null;

        // Super admin: can view any sites, optional filters.
        if ($user->isSuperAdmin()) {
            $siteQuery = Site::query();
            if ($requestedCompanyId) {
                $siteQuery->where('company_id', $requestedCompanyId);
            }
            if ($requestedSiteId) {
                $siteQuery->whereKey($requestedSiteId);
            }

            $siteIds = $siteQuery->pluck('id')->map(fn ($id) => (int) $id)->all();

            return [
                'company_id' => $requestedCompanyId,
                'site_id' => $requestedSiteId,
                'site_ids' => $siteIds,
            ];
        }

        // Company admin: scoped to assigned sites (membership + current_site_id); optional site_id filter must be allowed.
        if ($user->isCompanyAdmin()) {
            if ($requestedCompanyId !== null) {
                abort(403, 'Forbidden.');
            }

            $companyId = $user->resolveCompanyIdFromContext();
            if ($companyId === null) {
                return [
                    'company_id' => null,
                    'site_id' => null,
                    'site_ids' => [],
                ];
            }

            $allowed = array_values(array_unique(array_map('intval', $user->getAllowedSiteIds() ?? [])));
            if ($allowed === []) {
                return [
                    'company_id' => $companyId,
                    'site_id' => null,
                    'site_ids' => [],
                ];
            }

            if ($requestedSiteId !== null) {
                if (! in_array($requestedSiteId, $allowed, true)) {
                    abort(403, 'Forbidden.');
                }
                $siteIds = [$requestedSiteId];
            } else {
                $siteIds = $allowed;
            }

            return [
                'company_id' => $companyId,
                'site_id' => $requestedSiteId,
                'site_ids' => $siteIds,
            ];
        }

        // Site Manager: can filter by any enrolled/allowed site (memberships or current site).
        if ($user->hasRole(\App\Enums\UserRoleEnum::SITE_MANAGER)) {
            if ($requestedCompanyId !== null) {
                abort(403, 'Forbidden.');
            }

            $allowed = $user->getAllowedSiteIds() ?? [];
            $fallbackSiteId = (int) ($user->current_site_id ?? 0);
            if ($fallbackSiteId && ! in_array($fallbackSiteId, $allowed, true)) {
                $allowed[] = $fallbackSiteId;
            }

            $allowed = array_values(array_unique(array_map('intval', $allowed)));

            $siteId = $requestedSiteId ?: $fallbackSiteId;
            if ($requestedSiteId && ! in_array($requestedSiteId, $allowed, true)) {
                abort(403, 'Forbidden.');
            }

            return [
                'company_id' => null,
                'site_id' => $siteId ?: null,
                'site_ids' => $siteId ? [$siteId] : [],
            ];
        }

        // Supervisor (and all other roles): locked to current site only.
        if ($requestedCompanyId !== null || $requestedSiteId !== null) {
            abort(403, 'Forbidden.');
        }

        $siteId = (int) ($user->current_site_id ?? 0);

        return [
            'company_id' => null,
            'site_id' => $siteId ?: null,
            'site_ids' => $siteId ? [$siteId] : [],
        ];
    }
}
