<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignCorrectiveWorkOrderRequest extends FormRequest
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
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $assignedTo = $this->input('assigned_to');
            if ($assignedTo === null || $assignedTo === '') {
                return;
            }

            $technician = User::query()
                ->with(['assignedDepartments', 'roles'])
                ->find((int) $assignedTo);

            if (! $technician) {
                return;
            }

            if ((int) $technician->status !== UserStatusEnum::ACTIVE) {
                $validator->errors()->add('assigned_to', 'Only active technicians can be assigned.');

                return;
            }

            if (! $technician->hasRole(UserRoleEnum::TECHNICIAN)) {
                $validator->errors()->add('assigned_to', 'The selected user must be a technician.');

                return;
            }

            $workOrderId = $this->route('id') ?? $this->route('corrective_work_order') ?? $this->route('corrective-work-order');
            $workOrder = $workOrderId
                ? WorkOrder::query()->find((int) $workOrderId)
                : null;

            if (! $workOrder || $workOrder->department_id === null) {
                return;
            }

            $workOrderDepartmentId = (int) $workOrder->department_id;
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
