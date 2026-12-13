<?php

namespace App\Policies;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\Site;
use App\Models\User;

class UserPolicy
{
    // AuthServiceProvider grants super admins every ability before policy dispatch.
    public function view(User $actor, User $target): bool
    {
        return ! $target->isSuperAdmin() && $this->withinScope($actor, $target);
    }

    public function create(User $actor, array $data): bool
    {
        return $this->canAssignRole($actor, $data['role'])
            && $this->withinScope($actor, null, $data);
    }

    public function manage(User $actor, User $target, array $data = []): bool
    {
        $roles = $target->getRoleNames();
        if ($roles->isEmpty() || ! $roles->every(fn ($role) => $this->outranks($actor, $role))) {
            return false;
        }

        if (array_key_exists('password', $data)
            || (array_key_exists('email', $data) && $data['email'] !== $target->email)) {
            return false;
        }

        if (isset($data['role']) && $roles->all() !== [$data['role']]
            && ! $this->canAssignRole($actor, $data['role'])) {
            return false;
        }

        return $this->withinScope($actor, $target, $data);
    }

    public function bulkActivate(User $actor): bool
    {
        // Activation rotates each user's password.
        return $actor->isSuperAdmin();
    }

    private function canAssignRole(User $actor, string $role): bool
    {
        return $actor->can(PermissionEnum::USERS_CHANGE_ROLE) && $this->outranks($actor, $role);
    }

    private function outranks(User $actor, string $role): bool
    {
        // UserRoleEnum lists roles from highest to lowest privilege.
        $hierarchy = UserRoleEnum::all();
        $rank = array_search($role, $hierarchy, true);

        return $rank !== false
            && ! in_array($role, [UserRoleEnum::SUPER_ADMIN, UserRoleEnum::ADMIN], true)
            && $actor->hasAnyRole(array_slice($hierarchy, 0, $rank));
    }

    private function withinScope(User $actor, ?User $target, array $data = []): bool
    {
        $company = $actor->company_id ?? $actor->resolveCompanyIdFromContext();
        if (! $company) {
            $companies = $actor->getCompanyIdsFromAssignedSites();
            $company = count($companies) === 1 ? $companies[0] : null;
        }

        if (! $company || ($target?->company_id && $target->company_id != $company)
            || (isset($data['company_id']) && $data['company_id'] != $company)) {
            return false;
        }

        $existing = $target?->getAssignedSiteIdsForListing() ?? [];
        if ($target && ! $existing) {
            return false;
        }

        $requested = array_map('intval', $data['site_ids'] ?? []);
        if (isset($data['current_site_id'])
            && ! in_array((int) $data['current_site_id'], $requested ?: $existing, true)) {
            return false;
        }

        $allowed = Site::where('company_id', $company)->whereIn('id', $actor->getAllowedSiteIds())->pluck('id')->all();

        return ! array_diff($existing, $allowed) && ! array_diff($requested, $allowed);
    }
}
