<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupervisorTaskDetailWorkOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->wo_number,
            'description' => $this->description,
            'work_order_type' => $this->work_order_type,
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
            'status' => $this->status,
            'status_label' => WorkOrderStatusEnum::labels()[$this->status] ?? null,
            'assigned_to' => $this->assigned_to,
            'assigned_to_name' => $this->whenLoaded('assignedTo', fn () => $this->assignedTo?->full_name),
            'media' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'file_url' => MediaService::fileUrl($m->file_url),
            ])),
        ];
    }
}
