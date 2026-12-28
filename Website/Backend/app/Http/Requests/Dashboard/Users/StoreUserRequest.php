<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Support\ActiveExists;
use App\Support\PlatformAccess;
use App\Support\StaffDepartments;
use App\Support\UserCompanies;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** IC-23: a request that says nothing about the boxes gets the ones a new user of this role starts with. */
    protected function prepareForValidation(): void
    {
        if (! $this->hasAny(['web_access', 'mobile_access']) && is_string($this->input('role'))) {
            $this->merge(['web_access' => PlatformAccess::startsOnWeb($this->input('role')), 'mobile_access' => true]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // P1-30 (D2): departments must belong to the new user's company.
        $companyIds = UserCompanies::fromPayload($this->all());

        return [
            'company_id' => ['sometimes', 'nullable', 'integer', ActiveExists::live('companies')],
            'site_ids' => ['sometimes', 'nullable', 'array'],
            'site_ids.*' => ['integer', ActiveExists::site($this->integer('company_id') ?: null)],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer', ActiveExists::department($companyIds)],
            'department_ids' => ['sometimes', 'nullable', 'array'],
            'department_ids.*' => ['integer', ActiveExists::department($companyIds)],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            // P1-28 (DB-05): a deleted user's email can be used again.
            'email' => ['required', 'email', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', 'in:' . implode(',', UserRoleEnum::all())],
            'status' => ['sometimes', 'integer', 'in:' . implode(',', UserStatusEnum::all())],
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
     * Apply role-based site assignment validation after base rules pass.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // P1-29 (INT-08): admins, supervisors and technicians need at least one department.
            if (StaffDepartments::needsDepartment($this->input('role'))
                && (StaffDepartments::fromPayload($this->all()) ?? []) === []) {
                $validator->errors()->add('department_ids', StaffDepartments::MESSAGE);
            }

            $siteProblem = StaffDepartments::siteProblem(
                $this->input('role'),
                StaffDepartments::fromPayload($this->all()) ?? [],
                array_values(array_filter(array_map('intval', (array) $this->input('site_ids', [])))),
            );
            if ($siteProblem !== null) {
                $validator->errors()->add('department_ids', $siteProblem);
            }

            $platform = PlatformAccess::problem($this->boolean('web_access', true), $this->boolean('mobile_access', true), $this->input('role'));
            if ($platform !== null) {
                $validator->errors()->add('web_access', $platform);
            }

            // P1-28 (DB-05): a deleted user's employee ID can be used again.
            $employeeId = $this->input('employee_id');
            if ($employeeId !== null && $employeeId !== '') {
                $exists = DB::table('users')->where('employee_id', $employeeId)->whereNull('deleted_at')->exists();
                if ($exists) {
                    $validator->errors()->add('employee_id', 'The employee ID already exists.');

                    return;
                }
            }

            $role = $this->input('role');
            $siteIds = $this->input('site_ids');
            $companyId = $this->input('company_id');

            if ($role === UserRoleEnum::ADMIN) {
                if (empty($companyId)) {
                    $validator->errors()->add('company_id', 'The company_id field is required for the admin role.');
                }

                return;
            }

            // Owner decision (17 Dec): a technician or a client user may have more than one site,
            // like a supervisor or a site manager.
            $siteRoles = [UserRoleEnum::SUPERVISOR, UserRoleEnum::SITE_MANAGER, UserRoleEnum::STORE_KEEPER, UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER];
            if (in_array($role, $siteRoles, true) && (empty($siteIds) || ! is_array($siteIds))) {
                $validator->errors()->add('site_ids', 'At least one site must be assigned for this role.');
            }
        });
    }
}
