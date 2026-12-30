<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\ServiceClassEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PpmPlanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $description = $this->getTranslations('description');
        if (! is_array($description) || $description === []) {
            $description = null;
        } else {
            $hasNonEmptyDescription = collect($description)
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->isNotEmpty();

            if (! $hasNonEmptyDescription) {
                $description = null;
            }
        }

        return [
            'id' => $this->id,
            'plan_number' => $this->plan_number,
            'name' => $this->getTranslations('name'),
            'frequency' => $this->frequency,
            // V7 S4: machine schedule (null on classic plans)
            'hours_interval' => $this->hours_interval,
            'calendar_every' => $this->calendar_every,
            'trigger' => \App\Services\Industrial\RunningHoursSchedule::triggerLabel($this->resource),
            'status' => $this->status,
            'start_date' => $this->start_date?->toDateString(),
            'next_due' => $this->next_due?->toDateString(),
            'last_completed' => $this->last_completed?->toDateString(),
            'completion' => $this->when(
                $this->relationLoaded('current_schedule_work_orders'),
                function () {
                    $workOrders = $this->current_schedule_work_orders;
                    $completed = 0;
                    $total = 0;
                    foreach ($workOrders as $wo) {
                        foreach ($wo->maintenanceTasks as $task) {
                            $total++;
                            $pivot = $task->pivot;
                            if ($pivot && ($pivot->completed === true || $pivot->completed === 1)) {
                                $completed++;
                            }
                        }
                    }

                    return [
                        'completed_tasks' => $completed,
                        'total_tasks' => $total,
                        'percentage' => $total > 0 ? (int) round(100 * $completed / $total) : 0,
                    ];
                },
                [
                    'completed_tasks' => 0,
                    'total_tasks' => 0,
                    'percentage' => 0,
                ]
            ),
            'estimated_duration' => $this->estimated_duration !== null ? (float) $this->estimated_duration : null,
            'assign_due_days' => $this->assign_due_days !== null ? (int) $this->assign_due_days : null,
            'description' => $description,
            'site_id' => $this->site_id,
            // P1-32 (D3): the department that does this plan's work, and its optional category.
            'department_id' => $this->department_id,
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->getTranslations('name'),
                'code' => $this->department->code,
            ] : null),
            'department_category_id' => $this->department_category_id,
            'department_category' => $this->whenLoaded('departmentCategory', fn () => $this->departmentCategory ? [
                'id' => $this->departmentCategory->id,
                'name' => $this->departmentCategory->getTranslations('name'),
            ] : null),
            'service_class' => $this->service_class,
            'service_class_label' => $this->service_class !== null
                ? (ServiceClassEnum::labels()[(int) $this->service_class] ?? null)
                : null,
            'site' => SiteResource::make($this->whenLoaded('site')),
            'assets' => AssetResource::collection($this->whenLoaded('assets')),
            'checklists' => ChecklistResource::collection($this->whenLoaded('checklists')),
            'checklists_count' => $this->whenLoaded('checklists', fn () => $this->checklists->count()),
            // P1-26: who created the plan and who last edited it (null for older plans).
            'created_by' => $this->personSummary('creator', $this->created_by),
            'updated_by' => $this->personSummary('editor', $this->updated_by),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }

    /**
     * @return array{id: int, name: string|null}|null
     */
    private function personSummary(string $relation, mixed $userId): ?array
    {
        if ($userId === null) {
            return null;
        }

        $user = $this->relationLoaded($relation) ? $this->{$relation} : null;

        return [
            'id' => (int) $userId,
            'name' => $user?->full_name,
        ];
    }
}
