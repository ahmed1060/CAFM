<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderCardDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'wo_number' => $this->wo_number,
            'work_order_type' => $this->work_order_type,
            'work_order_type_label' => (int) $this->work_order_type === WorkOrderTypeEnum::PPM ? 'PPM' : 'Corrective',
            'service_type' => $this->service_type,
            'service_type_label' => ServiceTypeEnum::labels()[$this->service_type] ?? null,
            'description' => $this->description,
            'status' => $this->status,
            'site_id' => $this->site_id,
            'ppm_plan_id' => $this->ppm_plan_id,
            'target_resolution_at' => ApiTime::of($this->target_resolution_at),
            'completed_at' => ApiTime::of($this->completed_at),
            'created_at' => ApiTime::of($this->created_at),
            'site' => SiteResource::make($this->whenLoaded('site')),
            'assigned_to' => $this->assigned_to,
            'assigned_to_user' => UserResource::make($this->whenLoaded('assignedTo')),
            'reported_by' => $this->reported_by,
            'reported_by_user' => UserResource::make($this->whenLoaded('reportedBy')),
            'ppm_plan_name' => $this->relationLoaded('ppmPlan') && $this->ppmPlan
                ? $this->ppmPlan->getTranslations('name')
                : null,
        ];
    }
}
