<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'site_id' => $this->site_id,
            'building_id' => $this->building_id,
            'floor_id' => $this->floor_id,
            'name' => $this->getTranslations('name'),
            'description' => $this->getTranslations('description'),
            'unit_code' => $this->unit_code,
            'status' => $this->status,
            'site' => SiteResource::make($this->whenLoaded('site')),
            'building' => BuildingResource::make($this->whenLoaded('building')),
            'floor' => FloorResource::make($this->whenLoaded('floor')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
