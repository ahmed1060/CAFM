<?php

namespace App\Http\Requests\Dashboard\Units;

use App\Enums\UnitStatusEnum;
use App\Support\ActiveExists;
use App\Support\LocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUnitRequest extends FormRequest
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
            // P1-33 (INT-13): ignored; the unit takes its building's site.
            'site_id' => ['sometimes', 'nullable', 'integer'],
            'building_id' => ['required', 'integer', ActiveExists::live('buildings')],
            'floor_id' => ['nullable', 'integer', ActiveExists::live('floors')],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
            'unit_code' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'integer', Rule::in(UnitStatusEnum::all())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            LocationHierarchy::validateUnitPlacement($validator, $this->all());
        });
    }
}
