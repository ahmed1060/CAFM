<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * V7 / CAFM Industrial (S1).
 */
class ProductionLineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'site_id' => $this->site_id,
            'name' => $this->getTranslations('name'),
            'code' => $this->code,
            'sort_order' => (int) $this->sort_order,
            'machines_count' => $this->when(isset($this->assets_count), fn () => (int) $this->assets_count),
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
