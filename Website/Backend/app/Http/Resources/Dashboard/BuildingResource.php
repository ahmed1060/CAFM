<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BuildingResource extends JsonResource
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
            'name' => $this->getTranslations('name'),
            'description' => $this->getTranslations('description'),
            'site' => SiteResource::make($this->whenLoaded('site')),
            'zones_count' => $this->whenLoaded('zones', fn () => $this->zones->count()),
            'floors_count' => $this->when(isset($this->floors_count), (int) $this->floors_count),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
