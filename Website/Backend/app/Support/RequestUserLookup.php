<?php

namespace App\Support;

use App\Models\User;

/**
 * P1-39 (PERF-02c): users named on many rows of one response (for example who finished each
 * checklist task) are read once per request, with their roles and permissions. Bound as a scoped
 * service, so nothing is kept between requests or jobs.
 */
class RequestUserLookup
{
    /** @var array<int, User|null> */
    private array $users = [];

    public function find(int $id): ?User
    {
        if (! array_key_exists($id, $this->users)) {
            $this->users[$id] = User::query()->with(['roles.permissions', 'permissions'])->find($id);
        }

        return $this->users[$id];
    }
}
