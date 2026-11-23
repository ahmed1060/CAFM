<?php

namespace App\Traits;

use App\Enums\UserRoleEnum;
use App\Models\User;
use Illuminate\Http\Response;

trait HasPermissionTrait
{
    /**
     * Controller-level permission helper.
     *
     * NOTE: Do not confuse with $user->can(). This helper is intended for controllers
     * that want to abort with the right HTTP code when the current user lacks a permission.
     */
    protected function can(string $ability, string $guardName = null): bool
    {
        if (! auth()->check()) {
            abort(Response::HTTP_UNAUTHORIZED, __('auth.unauthenticated'));
        }

        $guard = $guardName ?: config('auth.defaults.guard');
        $user = auth()->guard($guard)->user();

        if (! $user || ! ($user instanceof User)) {
            abort(Response::HTTP_UNAUTHORIZED, __('auth.unauthenticated'));
        }

        /** @var User $user */

        // Super admin bypass (also enforced globally via Gate::before, but keep this safe here too).
        if ($user->hasRole(UserRoleEnum::SUPER_ADMIN)) {
            return true;
        }

        // Spatie integrates with Laravel Gate, so $user->can() checks permissions + roles.
        if ($user->can($ability)) {
            return true;
        }

        abort(Response::HTTP_FORBIDDEN, __('auth.unauthorized'));
    }
}
