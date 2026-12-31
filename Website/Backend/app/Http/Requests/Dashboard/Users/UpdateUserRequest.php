<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use App\Support\ActiveExists;
use App\Support\PlatformAccess;
use App\Support\StaffDepartments;
use App\Support\UserCompanies;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('user') ?? $this->route('id');

        // P1-30 (D2): departments must belong to the user's company (the one sent, else theirs).
        $companyIds = UserCompanies::fromPayload($this->all());
        if ($companyIds === [] && ($target = User::query()->find($userId)) !== null) {
            $companyIds = UserCompanies::idsFor($target);
        }

        return [
            'company_id' => ['sometimes', 'nullable', 'integer', ActiveExists::live('companies')],
            'site_ids' => ['sometimes', 'nullable', 'array'],
            'site_ids.*' => ['integer', ActiveExists::site($this->integer('company_id') ?: null)],
            'current_site_id' => ['sometimes', 'nullable', 'integer', ActiveExists::site($this->integer('company_id') ?: null)],
            'employee_id' => ['sometimes', 'nullable', 'string', 'max:50'],
            'department_id' => ['sometimes', 'nullable', 'integer', ActiveExists::department($companyIds)],
            'department_ids' => ['sometimes', 'nullable', 'array'],
            'department_ids.*' => ['integer', ActiveExists::department($companyIds)],
            // FRM-11: these can be changed but not blanked.
            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'last_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users', 'email')->ignore($userId)->whereNull('deleted_at')],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'nullable', 'string', Password::defaults()],
            'role' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', UserRoleEnum::all())],
            'status' => ['sometimes', 'nullable', 'integer', 'in:' . implode(',', UserStatusEnum::all())],
            'web_access' => ['sometimes', 'required', 'boolean'],
            'mobile_access' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'department_id.exists' => StaffDepartments::COMPANY_MESSAGE,
            'department_ids.*.exists' => StaffDepartments::COMPANY_MESSAGE,
        ];
    }

    /**
     * Keep at least one site for a technician or client user when site_ids is provided
     * (both may have more than one site, owner decision 17 Dec),
     * and enforce company_id for admin when reassigning.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // P1-29 (INT-08): an admin, supervisor or technician can't be left with no department,
            // whether the departments are cleared or the role changes to one of those.
            $payloadDepartments = StaffDepartments::fromPayload($this->all());
            $roleChanging = $this->filled('role');
            $siteIds = $this->input('site_ids') === null
                ? null
                : array_values(array_filter(array_map('intval', (array) $this->input('site_ids'))));
            if ($payloadDepartments !== null || $roleChanging || $siteIds !== null) {
                $target = User::query()->find($this->route('user') ?? $this->route('id'));
                if ($target) {
                    $role = $roleChanging ? (string) $this->input('role') : $target->getRoleNames()->first();
                    $siteProblem = StaffDepartments::siteProblemFor($target, $role, $payloadDepartments, $siteIds);
                    if ($siteProblem !== null) {
                        $validator->errors()->add('department_ids', $siteProblem);
                    }
                    $departments = $payloadDepartments ?? StaffDepartments::current((int) $target->id);
                    if (($payloadDepartments !== null || $roleChanging) && StaffDepartments::needsDepartment($role) && $departments === []) {
                        $validator->errors()->add('department_ids', StaffDepartments::MESSAGE);
                    }
                }
            }

            // IC-23: the boxes sent, else the user's own, must leave them somewhere to work.
            if ($this->hasAny(['web_access', 'mobile_access', 'role'])) {
                $target = User::query()->find($this->route('user') ?? $this->route('id'));
                $platform = $target === null ? null : PlatformAccess::problem(
                    $this->boolean('web_access', $target->web_access),
                    $this->boolean('mobile_access', $target->mobile_access),
                    $roleChanging ? (string) $this->input('role') : $target->getRoleNames()->first(),
                    // A new role takes the person's extra permissions away.
                    $roleChanging && ! $target->hasRole((string) $this->input('role')) ? [] : $target->getDirectPermissions()->pluck('name')->all(),
                );
                if ($platform !== null) {
                    $validator->errors()->add('web_access', $platform);
                }
            }

            // P1-28 (DB-05): a deleted user's employee ID can be used again.
            $employeeId = $this->input('employee_id');
            $userId = $this->route('user') ?? $this->route('id');
            if ($employeeId !== null && $employeeId !== '') {
                $exists = DB::table('users')
                    ->where('employee_id', $employeeId)
                    ->whereNull('deleted_at')
                    ->when($userId, fn ($q) => $q->where('id', '!=', $userId))
                    ->exists();
                if ($exists) {
                    $validator->errors()->add('employee_id', 'The employee ID already exists.');

                    return;
                }
            }

            $role = $this->input('role');
            $siteIds = $this->input('site_ids');

            if ($role === null || $siteIds === null) {
                return;
            }

            // Owner decision (17 Dec): a technician or a client user may have more than one site,
            // but sending an empty list can't leave them with none.
            if (in_array($role, [UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER], true)
                && is_array($siteIds) && count($siteIds) === 0) {
                $validator->errors()->add('site_ids', 'At least one site must be assigned for this role.');
            }
        });
    }
}
