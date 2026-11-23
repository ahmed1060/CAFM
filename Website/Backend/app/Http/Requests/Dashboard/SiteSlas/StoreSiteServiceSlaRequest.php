<?php

namespace App\Http\Requests\Dashboard\SiteSlas;

use App\Enums\ServiceTypeEnum;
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
                'exists:sites,id',
            ],
            'service_type' => ['required', 'integer', Rule::in(ServiceTypeEnum::all())],
            'priority' => ['required', 'integer', 'in:1,2,3,4'], // 1=emergency, 2=high, 3=medium, 4=low
            'response_time_during_minutes' => ['required', 'integer', 'min:0'],
            'resolution_time_during_minutes' => ['required', 'integer', 'min:0'],
            'response_time_after_minutes' => ['required', 'integer', 'min:0'],
            'resolution_time_after_minutes' => ['required', 'integer', 'min:0'],
        ];
    }
}
