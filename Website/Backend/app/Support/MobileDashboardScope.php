<?php

namespace App\Support;

use App\Models\User;

class MobileDashboardScope
{
    /**
     * Mobile dashboard scope:
     * - Site Manager / Supervisor: all assigned sites (memberships), plus current_site_id as fallback.
     * - Others: current_site_id only.
     *
     * @return array{site_id: int|null, site_ids: array<int>}
     */
    public static function resolve(User $user): array
    {
        $currentSiteId = $user->current_site_id !== null ? (int) $user->current_site_id : null;

        // Site Manager / Supervisor: use allowed sites list (memberships).
        if ($user->hasRole(\App\Enums\UserRoleEnum::SITE_MANAGER) || $user->hasRole(\App\Enums\UserRoleEnum::SUPERVISOR)) {
            $allowed = $user->getAllowedSiteIds() ?? [];
            $allowed = array_values(array_unique(array_map('intval', $allowed)));

            if ($currentSiteId !== null && ! in_array($currentSiteId, $allowed, true)) {
                $allowed[] = $currentSiteId;
            }

            return [
                'site_id' => $currentSiteId,
                'site_ids' => $allowed,
            ];
        }

        return [
            'site_id' => $currentSiteId,
            'site_ids' => $currentSiteId !== null ? [$currentSiteId] : [],
        ];
    }
}
