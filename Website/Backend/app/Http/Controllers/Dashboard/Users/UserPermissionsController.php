<?php

namespace App\Http\Controllers\Dashboard\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Users\SyncUserPermissionsRequest;
use App\Models\User;
use App\Support\ExtraPermissions;
use App\Support\PlatformAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Step 5.4 (CC-50): what one person may do on top of their role. The super admin's alone. */
class UserPermissionsController extends Controller
{
    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $this->ensureHasRoleToAddTo($user);

        return $this->responseData(['data' => $this->rights($user)]);
    }

    public function sync(SyncUserPermissionsRequest $request, User $user)
    {
        $this->ensureHasRoleToAddTo($user);
        $names = ExtraPermissions::beyondRole($user, $request->validated('permission_names'));

        // Taking the app away from someone who has no web would leave them nowhere to work (IC-23).
        $problem = PlatformAccess::problem($user->web_access, $user->mobile_access, $user->getRoleNames()->first(), $names);
        if ($problem !== null) {
            throw ValidationException::withMessages(['permission_names' => $problem]);
        }

        ExtraPermissions::set($user, $names, trim($request->validated('reason')));

        return $this->responseData(['message' => __('messages.user.permissions_updated'), 'data' => $this->rights($user->fresh())]);
    }

    private function ensureHasRoleToAddTo(User $user): void
    {
        abort_if($user->is_system, 404, 'User not found');
        abort_if($user->isSuperAdmin(), 422, __('messages.user.super_admin_has_all'));
    }

    /** @return array<string, mixed> */
    private function rights(User $user): array
    {
        return [
            'user_id' => $user->id,
            'full_name' => $user->full_name,
            'role' => $user->getRoleNames()->first(),
            'role_permissions' => $user->getPermissionsViaRoles()->pluck('name')->sort()->values()->all(),
            'extra_permissions' => ExtraPermissions::beyondRole($user, $user->getDirectPermissions()->pluck('name')->all()),
        ];
    }
}
