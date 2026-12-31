<?php

namespace App\Http\Controllers\Dashboard\Roles;

use App\Enums\PermissionEnum;
use App\Enums\SystemLogAction;
use App\Enums\UserRoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Roles\SyncRolePermissionsRequest;
use App\Http\Resources\Dashboard\PermissionDefinitionResource;
use App\Http\Resources\Dashboard\RoleSummaryResource;
use App\Support\Audit\AuditTrail;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:'.PermissionEnum::ROLES_VIEW_PERMISSIONS)->only(['index', 'roles', 'permissionsForRole']);
        $this->middleware('permission:'.PermissionEnum::ROLES_ASSIGN_PERMISSIONS)->only(['sync']);
    }

    /**
     * All roles (guard web) for role-configuration UI.
     */
    public function roles()
    {
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->where('name', '!=', UserRoleEnum::SUPER_ADMIN)
            ->orderBy('name')
            ->get();

        return RoleSummaryResource::collection($roles);
    }

    /**
     * Catalogue of all permissions (guard web) for role-configuration UI.
     */
    public function index()
    {
        $permissions = Permission::query()->where('guard_name', 'web')
            ->whereNotIn('name', PermissionEnum::notOnRolesScreen())
            ->orderBy('name')->get();

        return PermissionDefinitionResource::collection($permissions);
    }

    /**
     * Permissions currently assigned to the given role (guard web).
     */
    public function permissionsForRole(int|string $role_id)
    {
        $roleModel = $this->resolveWebRoleById($role_id);

        if (! $roleModel) {
            return $this->showMessage('Role not found.', 404);
        }

        $permissions = $roleModel->permissions
            ->where('guard_name', 'web')
            ->whereNotIn('name', PermissionEnum::notOnRolesScreen())
            ->sortBy('name')
            ->values();

        return PermissionDefinitionResource::collection($permissions)
            ->additional([
                'role_id' => $roleModel->id,
                'role' => $roleModel->name,
            ]);
    }

    /**
     * Replace a role's permissions with the given set (Spatie sync).
     *
     * Body: { "permission_names": ["assets.view_list", ...] }
     *
     * The super_admin role cannot be changed via this endpoint.
     */
    public function sync(SyncRolePermissionsRequest $request, int|string $role_id)
    {
        $roleModel = $this->resolveWebRoleById($role_id);

        if (! $roleModel) {
            return $this->showMessage('Role not found.', 404);
        }

        if ($roleModel->name === UserRoleEnum::SUPER_ADMIN) {
            return $this->showMessage('Cannot change permissions for the super admin role.', 422);
        }

        $assignableRoles = array_values(array_diff(UserRoleEnum::all(), [UserRoleEnum::SUPER_ADMIN]));
        if (! in_array($roleModel->name, $assignableRoles, true)) {
            return $this->showMessage('Invalid role.', 422);
        }

        // The screen does not show the names without effect, so saving it must not take them away.
        $names = array_values(array_unique([
            ...$request->validated('permission_names'),
            ...$roleModel->permissions->pluck('name')->intersect(PermissionEnum::notOnRolesScreen())->all(),
        ]));

        $permissionModels = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->get();

        app(AuditTrail::class)->links(
            $roleModel,
            'permissions',
            fn () => $roleModel->permissions()->pluck('name')->all(),
            fn () => $roleModel->syncPermissions($permissionModels),
            SystemLogAction::ROLE_PERMISSIONS_CHANGED,
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $this->responseData([
            'message' => 'Role permissions updated.',
            'role_id' => $roleModel->id,
            'role' => $roleModel->name,
            'permissions' => $roleModel->fresh()->permissions->pluck('name')->values()->all(),
        ]);
    }

    private function resolveWebRoleById(int|string $roleId): ?Role
    {
        $id = (int) $roleId;

        if ($id <= 0) {
            return null;
        }

        return Role::query()->whereKey($id)->where('guard_name', 'web')->first();
    }
}
