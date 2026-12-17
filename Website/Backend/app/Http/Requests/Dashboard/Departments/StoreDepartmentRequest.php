<?php

namespace App\Http\Requests\Dashboard\Departments;

use App\Support\UserCompanies;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDepartmentRequest extends FormRequest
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
            // P1-30 (D2): a department belongs to one company. A company admin may leave it out
            // when they work in only one company.
            'company_id' => [
                Rule::requiredIf(fn () => UserCompanies::of($this->user()) === null || count(UserCompanies::of($this->user())) !== 1),
                'nullable',
                'integer',
                Rule::exists('companies', 'id')->withoutTrashed(),
            ],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('company_id') && ! UserCompanies::allows($this->user(), $this->integer('company_id'))) {
                $validator->errors()->add('company_id', 'You can only add departments to your own company.');
            }
        });
    }

    /**
     * The validated data with the company filled in for a company admin of one company.
     *
     * @return array<string, mixed>
     */
    public function departmentData(): array
    {
        $data = $this->validated();
        if (empty($data['company_id'])) {
            $data['company_id'] = UserCompanies::of($this->user())[0];
        }

        return $data;
    }
}
