<?php

namespace App\Services;

use App\Models\ChecklistTaskGroup;
use App\Models\MaintenanceTask;
use App\Repositories\ChecklistTaskGroupRepository;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ChecklistTaskGroupService extends BaseService
{
    public function __construct(
        private ChecklistTaskGroupRepository $checklistTaskGroupRepository
    ) {
        parent::__construct($checklistTaskGroupRepository);
    }

    /**
     * INT-20: every company shares these groups, so one that a checklist still uses can't be deleted.
     * Its tasks would lose their grouping everywhere. Work orders keep a copy of the name (P1-28).
     */
    public function delete($model, bool $force_delete = false)
    {
        $tasks = MaintenanceTask::query()
            ->where('task_group_id', $model->id)
            ->whereHas('checklist')
            ->count();

        if ($tasks > 0) {
            throw ValidationException::withMessages([
                'task_group' => "This task group is still in use ({$tasks} checklist tasks). Move those tasks to another group first.",
            ]);
        }

        parent::delete($model, $force_delete);
    }

    /**
     * Look up a global group by English name, creating it only when authorized.
     */
    public function resolveByName(string $nameEn, ?string $nameAr, bool $allowCreation): ChecklistTaskGroup
    {
        $nameEn = trim($nameEn);
        $nameAr = trim((string) ($nameAr ?? $nameEn));

        $existing = ChecklistTaskGroup::query()
            ->where('name->en', $nameEn)
            ->first();

        if ($existing) {
            return $existing;
        }

        if (! $allowCreation) {
            throw new InvalidArgumentException('Select an existing task group or ask a super admin to create it.');
        }

        $maxOrder = ChecklistTaskGroup::query()->max('order') ?? 0;

        return ChecklistTaskGroup::query()->create([
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr !== '' ? $nameAr : $nameEn,
            ],
            'order' => $maxOrder + 1,
        ]);
    }
}
