<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\WorkOrder;
use App\Support\ActiveExists;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Support\LocationHierarchy;
use App\Traits\HandlesSiteScoping;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCorrectiveWorkOrderRequest extends FormRequest
{
    use HandlesSiteScoping;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $order = WorkOrder::query()->find($this->route('corrective_work_order'));
        $siteId = $order?->site_id;

        if ($order !== null) {
            $this->authorizeSiteAccessFor($order);
            abort_unless(
                CorrectiveWorkOrderDepartmentScope::canAccess($this->user(), $order),
                403,
                'You do not have access to this corrective work order.',
            );
            if ($this->user()->isSuperAdminOrCompanyAdmin() && $this->integer('site_id') > 0) {
                $siteId = $this->resolveAuthorizedSiteId($this->integer('site_id'));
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
            'asset_id' => ['nullable', 'integer', ActiveExists::asset($siteId)],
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
            $data = $this->all();
            if (! $this->user()->isSuperAdminOrCompanyAdmin() || ! isset($data['site_id'])) {
                $data['site_id'] = WorkOrder::query()->whereKey($this->route('corrective_work_order'))->value('site_id');
            }

            LocationHierarchy::validateWorkOrderLocation($validator, $data);
        });
    }
}
