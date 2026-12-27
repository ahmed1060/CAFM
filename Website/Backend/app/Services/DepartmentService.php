<?php

namespace App\Services;

use App\Enums\PpmPlanStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Models\Department;
use App\Models\PpmPlan;
use App\Models\WorkOrder;
use App\Repositories\DepartmentRepository;
use Illuminate\Validation\ValidationException;

class DepartmentService extends BaseService
{
    /**
     * Department service constructor.
     *
     * @param  \App\Repositories\DepartmentRepository $departmentRepository
     */
    public function __construct(
        private DepartmentRepository $departmentRepository
    ) {
        parent::__construct($departmentRepository);
    }

    /**
     * CC-30: a department that still has open work orders or PPM plans in use can't be deleted.
     * Its people would stop seeing that work, and its plans would go on making orders for it.
     */
    public function delete($model, bool $force_delete = false): void
    {
        $orders = WorkOrder::query()
            ->where('department_id', $model->id)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->count();
        $plans = PpmPlan::query()
            ->where('department_id', $model->id)
            ->where('status', '!=', PpmPlanStatusEnum::COMPLETED)
            ->count();

        $parts = array_filter([
            $orders > 0 ? "open work orders: {$orders}" : null,
            $plans > 0 ? "PPM plans: {$plans}" : null,
        ]);
        if ($parts !== []) {
            throw ValidationException::withMessages([
                'department' => 'This department is still in use (' . implode(', ', $parts) . '). Close or move those first.',
            ]);
        }

        parent::delete($model, $force_delete);
    }
}
