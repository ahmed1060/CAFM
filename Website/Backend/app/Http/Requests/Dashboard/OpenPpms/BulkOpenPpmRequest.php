<?php

namespace App\Http\Requests\Dashboard\OpenPpms;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkOpenPpmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(['assign', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
            'assigned_to' => [
                Rule::requiredIf(fn () => $this->input('action') === 'assign'),
                'nullable',
                'integer',
                ActiveExists::live('users'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.in' => 'Action must be either assign or delete.',
            'assigned_to.required' => 'A technician (assigned_to) is required when action is assign.',
        ];
    }
}
