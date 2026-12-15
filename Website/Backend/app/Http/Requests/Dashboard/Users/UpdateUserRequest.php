<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Support\ActiveExists;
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

        return [
            'company_id' => ['sometimes', 'nullable', 'integer', 'exists:companies,id'],
            'site_ids' => ['sometimes', 'nullable', 'array'],
            'site_ids.*' => ['integer', ActiveExists::site($this->integer('company_id') ?: null)],
            'current_site_id' => ['sometimes', 'nullable', 'integer', ActiveExists::site($this->integer('company_id') ?: null)],
            'employee_id' => ['sometimes', 'nullable', 'string', 'max:50'],
            'department_id' => ['sometimes', 'nullable', 'integer', ActiveExists::department()],
            'department_ids' => ['sometimes', 'nullable', 'array'],
            'department_ids.*' => ['integer', ActiveExists::department()],
            // FRM-11: these can be changed but not blanked.
            'first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'middle_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'last_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique('users')->ignore($userId)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'password' => ['sometimes', 'nullable', 'string', Password::defaults()],
            'role' => ['sometimes', 'nullable', 'string', 'in:' . implode(',', UserRoleEnum::all())],
            'status' => ['sometimes', 'nullable', 'integer', 'in:' . implode(',', UserStatusEnum::all())],
        ];
    }

    /**
     * Enforce single-site rule for technician/client when site_ids is provided,
     * and enforce company_id for admin when reassigning.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // employee_id uniqueness checked against the raw table so soft-deleted
            // records are included (the DB unique index covers all rows).
            $employeeId = $this->input('employee_id');
            $userId = $this->route('user') ?? $this->route('id');
            if ($employeeId !== null && $employeeId !== '') {
                $exists = DB::table('users')
                    ->where('employee_id', $employeeId)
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

            if (in_array($role, [UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER], true)) {
                if (is_array($siteIds) && count($siteIds) > 1) {
                    $validator->errors()->add('site_ids', 'Technician and client users can only be assigned to exactly one site.');
                }
                if (is_array($siteIds) && count($siteIds) === 0) {
                    $validator->errors()->add('site_ids', 'Exactly one site must be assigned for technician and client roles.');
                }
            }
        });
    }
}
