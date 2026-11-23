<?php

namespace App\Http\Requests\Dashboard\Units;

use App\Enums\UnitStatusEnum;
use App\Models\Unit;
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
            'site_id' => ['sometimes', 'integer', 'exists:sites,id'],
            'building_id' => ['sometimes', 'required', 'integer', 'exists:buildings,id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id'],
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
