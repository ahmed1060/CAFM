<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetCategoryResource extends JsonResource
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
            'parent_id' => $this->parent_id,
            'level' => $this->level,
            'name' => $this->getTranslations('name'),
            'code' => $this->code,
            'sub_categories_count' => $this->when(isset($this->sub_categories_count), fn () => $this->sub_categories_count),
            'types_count' => $this->when(isset($this->types_count), fn () => $this->types_count),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
