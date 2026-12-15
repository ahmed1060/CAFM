<?php

namespace App\Http\Requests\Dashboard\Users;

use Illuminate\Validation\Rules\Password;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreUserRequest extends FormRequest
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
        return [
            'company_id' => ['sometimes', 'nullable', 'integer', 'exists:companies,id'],
            'site_ids' => ['sometimes', 'nullable', 'array'],
            'site_ids.*' => ['integer', ActiveExists::site($this->integer('company_id') ?: null)],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer', ActiveExists::department()],
            'department_ids' => ['sometimes', 'nullable', 'array'],
            'department_ids.*' => ['integer', ActiveExists::department()],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', 'in:' . implode(',', UserRoleEnum::all())],
            'status' => ['sometimes', 'integer', 'in:' . implode(',', UserStatusEnum::all())],
        ];
    }

    /**
     * Apply role-based site assignment validation after base rules pass.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // employee_id uniqueness checked against the raw table so soft-deleted
            // records are included (the DB unique index covers all rows).
            $employeeId = $this->input('employee_id');
            if ($employeeId !== null && $employeeId !== '') {
                $exists = DB::table('users')->where('employee_id', $employeeId)->exists();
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

            if (in_array($role, [UserRoleEnum::SUPERVISOR, UserRoleEnum::SITE_MANAGER], true)) {
                if (empty($siteIds) || ! is_array($siteIds)) {
                    $validator->errors()->add('site_ids', 'At least one site must be assigned for supervisor and site manager roles.');
                }

                return;
            }

            if (in_array($role, [UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER], true)) {
                if (empty($siteIds) || ! is_array($siteIds)) {
                    $validator->errors()->add('site_ids', 'Exactly one site must be assigned for technician and client roles.');

                    return;
                }
                if (count($siteIds) > 1) {
                    $validator->errors()->add('site_ids', 'Technician and client users can only be assigned to exactly one site.');
                }
            }
        });
    }
}
