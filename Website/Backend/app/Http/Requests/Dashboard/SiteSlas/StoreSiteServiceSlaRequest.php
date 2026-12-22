<?php

namespace App\Http\Requests\Dashboard\SiteSlas;

use App\Enums\ServiceTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiteServiceSlaRequest extends FormRequest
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
            'site_id' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => $this->user()?->isSuperAdmin()),
                'nullable',
                'integer',
                ActiveExists::live('sites'),
            ],
            // P1-31 (D1): the SLA is set per department. service_type is kept for app versions
            // already installed and is mapped to the company's same-named department (else Maintenance).
            'department_id' => ['nullable', 'integer'],
            'service_type' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceTypeEnum::all())],
            'priority' => ['required', 'integer', 'in:1,2,3,4'], // 1=emergency, 2=high, 3=medium, 4=low
            'response_time_during_minutes' => ['required', 'integer', 'min:0'],
            'resolution_time_during_minutes' => ['required', 'integer', 'min:0'],
            'response_time_after_minutes' => ['required', 'integer', 'min:0'],
            'resolution_time_after_minutes' => ['required', 'integer', 'min:0'],
        ];
    }
}
