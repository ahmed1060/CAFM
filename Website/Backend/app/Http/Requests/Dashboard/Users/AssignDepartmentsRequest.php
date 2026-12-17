<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Models\User;
use App\Support\ActiveExists;
use App\Support\StaffDepartments;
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
        return [
            // P1-29: an empty list clears the departments (only allowed for roles that don't need one).
            'department_ids' => ['present', 'array'],
            'department_ids.*' => ['required', 'integer', ActiveExists::department()],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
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
