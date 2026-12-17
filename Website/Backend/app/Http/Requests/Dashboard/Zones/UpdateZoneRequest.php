<?php

namespace App\Http\Requests\Dashboard\Zones;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class UpdateZoneRequest extends FormRequest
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
            // P1-33 (INT-13): ignored; the zone takes its building's site.
            'site_id' => ['sometimes', 'nullable', 'integer'],
            'building_id' => ['sometimes', 'required', 'integer', ActiveExists::live('buildings')],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'zone_type' => ['nullable', 'array'],
            'zone_type.en' => ['nullable', 'string', 'max:255'],
            'zone_type.ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
        ];
    }
}
