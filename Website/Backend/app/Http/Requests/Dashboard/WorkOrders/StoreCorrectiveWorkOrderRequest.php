<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Support\LocationHierarchy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCorrectiveWorkOrderRequest extends FormRequest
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
        // $priorityRule = $this->user()?->hasRole(UserRoleEnum::CLIENT_USER)
        //     ? Rule::in([WorkOrderPriorityEnum::LOW, WorkOrderPriorityEnum::MEDIUM])
        //     : Rule::in(WorkOrderPriorityEnum::all());

        $rules = [
            'site_id' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => $this->user()?->isSuperAdmin()),
                'nullable',
                'integer',
                'exists:sites,id',
            ],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'sub_location' => ['nullable', 'string', 'max:255'],
            'service_type' => ['required', 'integer', Rule::in(ServiceTypeEnum::all())],
            'priority' => ['required', 'integer'],
            'description' => ['required', 'string'],
            'asset_id' => ['nullable', 'integer', 'exists:assets,id'],
            'external_request_id' => ['nullable', 'string', 'max:255'],
            'external_source' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['string'], // URLs or identifiers from media upload
        ];

        $rules['maintenance_category'] = [
            Rule::requiredIf(fn () => $this->input('service_type') == ServiceTypeEnum::MAINTENANCE),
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
