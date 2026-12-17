<?php

namespace App\Rules;

use App\Models\User;
use App\Models\WorkOrder;
use App\Support\ActiveExists;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

/**
 * P1-32 (B7): one rule for every technician pick on a work order (corrective or PPM,
 * single or bulk). The technician must be an active technician who is a member of the
 * work order's site and, when the work order has a department, works in that department.
 */
class AssignableTechnicianRule implements ValidationRule
{
    public function __construct(private readonly WorkOrder $workOrder)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $reason = self::reason($value, $this->workOrder);

        if ($reason === 'department') {
            $fail('The technician must belong to the same department as the work order.');
        } elseif ($reason !== null) {
            $fail('The selected technician is not an active technician at this site.');
        }
    }

    public static function passes(mixed $technicianId, WorkOrder $workOrder): bool
    {
        return self::reason($technicianId, $workOrder) === null;
    }

    /**
     * Null when the technician can take the work order; otherwise 'technician' or 'department'.
     */
    public static function reason(mixed $technicianId, WorkOrder $workOrder): ?string
    {
        $activeAtSite = Validator::make(
            ['assigned_to' => $technicianId],
            ['assigned_to' => ['required', 'integer', ActiveExists::technician($workOrder->site_id)]],
        )->passes();

        if (! $activeAtSite) {
            return 'technician';
        }

        if ($workOrder->department_id === null) {
            return null;
        }

        $technician = User::query()->find((int) $technicianId);

        return in_array((int) $workOrder->department_id, $technician?->getAssignedDepartmentIds() ?? [], true)
            ? null
            : 'department';
    }
}
