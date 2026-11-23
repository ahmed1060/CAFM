<?php

namespace App\Http\Resources\Dashboard;

use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidentMediaResource extends JsonResource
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
            'incident_id' => $this->incident_id,
            'file_url' => MediaService::publicUrl($this->file_url),
            'uploaded_by' => $this->uploaded_by,
            'uploaded_at' => $this->uploaded_at?->toDateTimeString(),
            'uploader' => UserResource::make($this->whenLoaded('uploader')),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
