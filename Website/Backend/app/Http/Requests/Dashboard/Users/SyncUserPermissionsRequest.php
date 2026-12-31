<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Enums\PermissionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Step 5.4: only the super admin gives one person more than their role, and says why. */
class SyncUserPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'permission_names' => ['present', 'array'],
            'permission_names.*' => [
                'string',
                'max:255',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
                Rule::notIn(PermissionEnum::notOnRolesScreen()),
            ],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
