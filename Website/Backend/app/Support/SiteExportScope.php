<?php

namespace App\Support;

use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class SiteExportScope
{
    /**
     * @return array<int>
     */
    public static function resolveSiteIds(User $user, ?int $requestSiteId = null): array
    {
        if ($requestSiteId !== null) {
            if (! $user->isSuperAdmin()) {
                Gate::authorize('access-site', $requestSiteId);
            }

            return [$requestSiteId];
        }

        if ($user->isSuperAdmin()) {
            return Site::query()->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return array_values(array_map('intval', $user->getAllowedSiteIds() ?? []));
    }
}
