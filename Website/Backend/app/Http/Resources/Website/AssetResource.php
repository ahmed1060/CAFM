<?php

namespace App\Http\Resources\Website;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'serial_number' => $this->serial_number,
            'name' => $this->getTranslations('name'),
            'category_id' => $this->category_id,
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'site_id' => $this->site_id,
            'location_details' => $this->location_details,
            'qr_code_url' => $this->qr_code_url,
            'installation_date' => $this->installation_date?->toDateString(),
            'warranty_expiry' => $this->warranty_expiry?->toDateString(),
            'last_maintenance_date' => $this->last_maintenance_date?->toDateString(),
            'next_maintenance_date' => $this->next_maintenance_date?->toDateString(),
            'specifications' => $this->specifications,
            'status' => $this->status,
            'site' => \App\Http\Resources\Dashboard\SiteResource::make($this->whenLoaded('site')),
            'category' => \App\Http\Resources\Dashboard\AssetCategoryResource::make($this->whenLoaded('category')),
            'media' => \App\Http\Resources\Dashboard\AssetMediaResource::collection($this->whenLoaded('media')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
