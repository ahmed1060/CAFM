<?php

namespace App\Http\Resources\Website;

use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkOrderCorrectiveResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     * Returns only the fields from StoreWorkOrderRequest for corrective work orders.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'site_id' => $this->site_id,
            'building_id' => $this->building_id,
            'floor_id' => $this->floor_id,
            'unit_id' => $this->unit_id,
            'sub_location' => $this->sub_location,
            'work_order_type' => $this->work_order_type,
            'service_type' => $this->service_type,
            'maintenance_category' => $this->maintenance_category,
            // P1-31 (D1): the category of the request's department.
            'department_category_id' => $this->department_category_id,
            'department_category' => $this->whenLoaded('departmentCategory', fn () => $this->departmentCategory ? [
                'id' => $this->departmentCategory->id,
                'name' => $this->departmentCategory->getTranslations('name'),
            ] : null),
            'priority' => $this->priority,
            'description' => $this->description,
            'asset_id' => $this->asset_id,
            'asset' => AssetResource::make($this->whenLoaded('asset')),
            'external_request_id' => $this->external_request_id,
            'external_source' => $this->external_source,
            'photos' => $this->whenLoaded('media', fn () => $this->media->map(fn ($m) => [
                'id' => $m->id,
                'file_url' => MediaService::fileUrl($m->file_url),
                'uploaded_by' => $m->uploaded_by,
            ])),
        ];
    }
}
