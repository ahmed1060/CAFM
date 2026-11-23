<?php

namespace App\Http\Requests\Dashboard\Zones;

use Illuminate\Foundation\Http\FormRequest;

class StoreZoneRequest extends FormRequest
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
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'zone_type' => ['nullable', 'array'],
            'zone_type.en' => ['nullable', 'string', 'max:255'],
            'zone_type.ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
        ];
    }
}
