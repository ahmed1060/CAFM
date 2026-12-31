<?php

namespace App\Support;

use App\Enums\SystemLogAction;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Spatie\Permission\Models\Permission;

/**
 * Permissions given to one person on top of their role (step 5.4, decided by Moez on 26 Dec 2026):
 * they only add, they hold on every site the person has, and they go when the role changes.
 */
final class ExtraPermissions
{
    /**
     * @param  list<string>  $names
     * @return list<string> the ones the person's role does not give already
     */
    public static function beyondRole(User $user, array $names): array
    {
        $extra = array_values(array_unique(array_diff($names, $user->getPermissionsViaRoles()->pluck('name')->all())));
        sort($extra);

        return $extra;
    }

    /** @param  list<string>  $names */
    public static function set(User $user, array $names, ?string $reason): void
    {
        $before = $user->permissions()->pluck('name')->all();
        if (array_diff($names, $before) === [] && array_diff($before, $names) === []) {
            return;
        }

        app(AuditTrail::class)->links(
            $user,
            'permissions',
            fn () => $user->permissions()->pluck('name')->all(),
            fn () => $user->syncPermissions(Permission::query()->where('guard_name', 'web')->whereIn('name', $names)->get()),
            SystemLogAction::USER_PERMISSIONS_CHANGED,
            array_filter(['permission_reason' => $reason]),
        );
    }
}
