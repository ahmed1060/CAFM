<?php

namespace App\Http\Requests\Dashboard\Units;

use App\Enums\UnitStatusEnum;
use App\Models\Unit;
use App\Support\ActiveExists;
use App\Support\LocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUnitRequest extends FormRequest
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
            'building_id' => ['sometimes', 'required', 'integer', ActiveExists::live('buildings')],
            'floor_id' => ['nullable', 'integer', ActiveExists::live('floors')],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'description' => ['nullable', 'array'],
            'description.en' => ['nullable', 'string'],
            'description.ar' => ['nullable', 'string'],
            'unit_code' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'integer', Rule::in(UnitStatusEnum::all())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $unit = Unit::query()->find($this->route('unit'));
            LocationHierarchy::validateUnitPlacement($validator, $this->all(), $unit);
        });
    }
}
