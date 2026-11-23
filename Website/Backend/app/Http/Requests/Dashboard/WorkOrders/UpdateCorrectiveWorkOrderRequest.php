<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Support\LocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCorrectiveWorkOrderRequest extends FormRequest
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
        $rules = [
            'site_id' => ['sometimes', 'integer', 'exists:sites,id'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'building_id' => ['sometimes', 'integer', 'exists:buildings,id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'sub_location' => ['nullable', 'string', 'max:255'],
            'service_type' => ['sometimes', 'integer', Rule::in(ServiceTypeEnum::all())],
            'priority' => ['sometimes', 'integer', Rule::in(WorkOrderPriorityEnum::all())],
            'description' => ['sometimes', 'string'],
            'asset_id' => ['nullable', 'integer', 'exists:assets,id'],
        ];

        $rules['maintenance_category'] = [
            Rule::requiredIf(fn () => $this->input('service_type') === ServiceTypeEnum::MAINTENANCE),
            'nullable',
            'integer',
            Rule::in(MaintenanceCategoryEnum::all()),
        ];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            LocationHierarchy::validateWorkOrderLocation($validator, $this->all());
        });
    }
}
