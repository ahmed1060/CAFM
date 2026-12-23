<?php

namespace App\Support;

use App\Models\Site;
use App\Models\User;

/**
 * P1-30 (D2): the companies a user works in.
 *
 * A super admin works in every company (null). Anyone else works in the company on their
 * account and the companies of their sites (current and assigned).
 */
final class UserCompanies
{
    /**
     * @return list<int>|null null means every company
     */
    public static function of(?User $user): ?array
    {
        if ($user === null) {
            return [];
        }

        if ($user->isSuperAdmin()) {
            return null;
        }

        return self::idsFor($user);
    }

    /**
     * The companies a user belongs to, whatever their role.
     *
     * @return list<int>
     */
    public static function idsFor(User $user): array
    {
        $ids = array_map('intval', $user->getCompanyIdsFromAssignedSites());

        $context = $user->resolveCompanyIdFromContext();
        if ($context !== null) {
            $ids[] = (int) $context;
        }

        if ($user->company_id !== null) {
            $ids[] = (int) $user->company_id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * The companies a user being created or edited would belong to: the company sent,
     * else the companies of the sites sent.
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    public static function fromPayload(array $data): array
    {
        if (! empty($data['company_id'])) {
            return [(int) $data['company_id']];
        }

        $siteIds = array_filter(array_map('intval', (array) ($data['site_ids'] ?? [])));
        if ($siteIds === []) {
            return [];
        }

        return Site::withoutGlobalScopes()
            ->whereIn('id', $siteIds)
            ->pluck('company_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * True when the actor may work with records of this company.
     */
    public static function allows(?User $user, ?int $companyId): bool
    {
        if ($companyId === null) {
            return false;
        }

        $ids = self::of($user);

        return $ids === null || in_array($companyId, $ids, true);
    }
}
