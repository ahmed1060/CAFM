<?php

namespace App\Traits;

use App\Models\User;

trait HandlesUserSiteAssignment
{
    /**
     * Map incoming site_id (e.g. from "Select Site") to current_site_id
     * so downstream logic can consistently rely on current_site_id.
     */
    protected function mapSiteIdToCurrentSiteId(array $data): array
    {
        if (isset($data['site_id'])) {
            $data['current_site_id'] = $data['site_id'];
            unset($data['site_id']);
        }

        return $data;
    }

    /**
     * Delegates to {@see User::syncPrimarySiteMembershipFromCurrentSite()} (also run on save when current_site_id is set).
     */
    protected function syncPrimarySiteMembership(User $user): void
    {
        $user->syncPrimarySiteMembershipFromCurrentSite();
    }
}
