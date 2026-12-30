<?php

namespace App\Http\Resources\Dashboard;

use App\Services\MediaService;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetMediaResource extends JsonResource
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
            'asset_id' => $this->asset_id,
            'media_type' => $this->media_type,
            'file_url' => MediaService::fileUrl($this->file_url),
            'file_name' => $this->file_name,
            'file_size' => $this->file_size,
            'uploaded_by' => $this->uploaded_by,
            'uploaded_at' => ApiTime::of($this->uploaded_at),
            'uploader' => UserResource::make($this->whenLoaded('uploader')),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
