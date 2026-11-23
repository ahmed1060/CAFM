<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ZoneResource extends JsonResource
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
            'site_id' => $this->site_id,
            'building_id' => $this->building_id,
            'name' => $this->getTranslations('name'),
            'zone_type' => $this->getTranslations('zone_type'),
            'description' => $this->getTranslations('description'),
            'site' => SiteResource::make($this->whenLoaded('site')),
            'building' => BuildingResource::make($this->whenLoaded('building')),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
