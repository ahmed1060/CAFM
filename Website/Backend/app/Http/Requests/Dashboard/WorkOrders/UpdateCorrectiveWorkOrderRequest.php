<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\WorkOrder;
use App\Support\ActiveExists;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Support\LocationHierarchy;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCorrectiveWorkOrderRequest extends FormRequest
{
    use AuthorizesSiteAccess;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $assetRules = ['nullable', 'integer'];
        if ($this->filled('asset_id')) {
            $order = WorkOrder::query()->find($this->route('corrective_work_order'));
            if ($order !== null) {
                $this->authorizeSiteAccessFor($order);
                abort_unless(
                    CorrectiveWorkOrderDepartmentScope::canAccess($this->user(), $order),
                    403,
                    'You do not have access to this corrective work order.',
                );

                $siteId = $this->user()->isSuperAdminOrCompanyAdmin()
                    ? ($this->integer('site_id') ?: $order->site_id)
                    : $order->site_id;

                $assetRules[] = ActiveExists::asset($siteId);
            }
        }

        $rules = [
            'site_id' => ['sometimes', 'integer', ActiveExists::site()],
            'department_id' => ['sometimes', 'nullable', 'integer', ActiveExists::department()],
            'building_id' => ['sometimes', 'integer', 'exists:buildings,id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'sub_location' => ['nullable', 'string', 'max:255'],
            'service_type' => ['sometimes', 'integer', Rule::in(ServiceTypeEnum::all())],
            'priority' => ['sometimes', 'integer', Rule::in(WorkOrderPriorityEnum::all())],
            'description' => ['sometimes', 'string'],
            'asset_id' => $assetRules,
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
