<?php

namespace App\Http\Requests\Dashboard\Departments;

use App\Enums\ServiceClassEnum;
use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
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
            // P1-30 (D2): a department stays with its company.
            'company_id' => ['prohibited'],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
            'active' => ['sometimes', 'boolean'],
            // P1-31 (D1): a short code, unique in the company, and the Soft/Hard service class.
            'code' => ['sometimes', 'nullable', 'string', 'max:50', Rule::unique('departments', 'code')
                ->where('company_id', (int) Department::query()->whereKey($this->route('department'))->value('company_id'))
                ->ignore($this->route('department'))],
            'service_class' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceClassEnum::all())],
        ];
    }
}
