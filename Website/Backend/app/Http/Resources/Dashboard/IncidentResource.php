<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentResource extends JsonResource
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
            'incident_number' => $this->incident_number,
            'site_id' => $this->site_id,
            'site' => SiteResource::make($this->whenLoaded('site')),
            'asset_id' => $this->asset_id,
            'asset' => $this->whenLoaded('asset', fn () => $this->asset ? [
                'id' => $this->asset->id,
                'serial_number' => $this->asset->serial_number,
                'name' => $this->asset->getTranslations('name'),
            ] : null),
            'building_id' => $this->building_id,
            'building' => $this->whenLoaded('building', fn () => $this->building ? [
                'id' => $this->building->id,
                'name' => $this->building->getTranslations('name'),
            ] : null),
            'floor_id' => $this->floor_id,
            'floor' => $this->whenLoaded('floor', fn () => $this->floor ? [
                'id' => $this->floor->id,
                'name' => $this->floor->getTranslations('name'),
            ] : null),
            'title' => $this->title,
            'type' => $this->type,
            'classification' => $this->classification,
            'severity' => $this->severity,
            'status' => $this->status,
            'description' => $this->description,
            'specific_location' => $this->specific_location,
            'injured_affected_persons' => $this->injured_affected_persons ?? [],
            'witnesses' => $this->witnesses ?? [],
            'immediate_actions_taken' => $this->immediate_actions_taken,
            'contributing_factors' => $this->contributing_factors ?? [],
            'additional_comments' => $this->additional_comments,
            'violation' => $this->violation,
            'escalation_required' => $this->escalation_required,
            'occurred_at' => ApiTime::of($this->occurred_at),
            'reported_by_id' => $this->reported_by_id,
            'reported_by' => UserResource::make($this->whenLoaded('reportedBy')),
            'media' => IncidentMediaResource::collection($this->whenLoaded('media')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
