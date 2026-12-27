<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Models\User;
use App\Support\ActiveExists;
use App\Support\StaffDepartments;
use App\Support\UserCompanies;
use Illuminate\Foundation\Http\FormRequest;

class AssignDepartmentsRequest extends FormRequest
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
        // P1-30 (D2): only departments of the user's own company.
        $target = User::query()->find($this->route('id'));
        $companyIds = $target !== null ? UserCompanies::idsFor($target) : [];

        return [
            // P1-29: an empty list clears the departments (only allowed for roles that don't need one).
            'department_ids' => ['present', 'array'],
            'department_ids.*' => ['required', 'integer', ActiveExists::department($companyIds)],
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = User::query()->find($this->route('id'));
            $siteProblem = $user
                ? StaffDepartments::siteProblemFor($user, $user->getRoleNames()->first(), StaffDepartments::fromPayload($this->all()), null)
                : null;
            if ($siteProblem !== null) {
                $validator->errors()->add('department_ids', $siteProblem);
            }

            // P1-29 (INT-08): admins, supervisors and technicians keep at least one department.
            if ((array) $this->input('department_ids', []) !== []) {
                return;
            }
            $target = User::query()->find($this->route('id'));
            if ($target && StaffDepartments::needsDepartment($target->getRoleNames()->first())) {
                $validator->errors()->add('department_ids', StaffDepartments::MESSAGE);
            }
        });
    }
}
