<?php

namespace App\Http\Requests\Dashboard\Sites;

use Illuminate\Foundation\Http\FormRequest;

class AssignSiteManagerRequest extends FormRequest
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
            'site_manager_id' => [
                'required',
                'integer',
                'exists:users,id',
                // Ensure the user exists and optionally check if they have Site Manager role
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'site_manager_id.required' => 'Site manager is required.',
            'site_manager_id.exists' => 'The selected user does not exist.',
        ];
    }
}
