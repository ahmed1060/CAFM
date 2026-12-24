<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\WorkOrderPriorityEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupervisorUnassignedTaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->wo_number,
            'title' => $this->description,
            'site' => $this->whenLoaded('site', function () {
                if (! $this->site) {
                    return null;
                }

                return [
                    'name' => $this->site->getTranslations('name'),
                ];
            }),
            'department' => $this->whenLoaded('department', fn () => $this->department ? [
                'id' => $this->department->id,
                'name' => $this->department->getTranslations('name'),
            ] : null),
            'priority' => [
                'value' => $this->priority,
                'label' => WorkOrderPriorityEnum::labels()[$this->priority] ?? null,
            ],
            'status' => 'unassigned',
        ];
    }
}
