<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Models\User;
use App\Models\WorkOrder;
use App\Support\ActiveExists;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignCorrectiveWorkOrderRequest extends FormRequest
{
    use AuthorizesSiteAccess;

    private ?WorkOrder $workOrder = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $this->workOrder = WorkOrder::query()->find($this->route('id'));
        $rules = ['required', 'integer'];
        if ($this->workOrder !== null) {
            $this->authorizeSiteAccessFor($this->workOrder);
            abort_unless(
                CorrectiveWorkOrderDepartmentScope::canAccess($this->user(), $this->workOrder),
                403,
                'You do not have access to this corrective work order.',
            );

            $rules[] = ActiveExists::technician($this->workOrder->site_id);
        }

        return ['assigned_to' => $rules];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->workOrder?->department_id === null) {
                return;
            }

            $technician = User::query()
                ->with('assignedDepartments')
                ->find($this->integer('assigned_to'));

            if (! $technician) {
                return;
            }

            $workOrderDepartmentId = (int) $this->workOrder->department_id;
            $technicianDepartmentIds = $technician->getAssignedDepartmentIds();

            if (! in_array($workOrderDepartmentId, $technicianDepartmentIds, true)) {
                $validator->errors()->add(
                    'assigned_to',
                    'The technician must belong to the same department as the corrective request.'
                );
            }
        });
    }
}
