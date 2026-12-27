<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartmentResource extends JsonResource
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
            'company_id' => $this->company_id,
            'name' => $this->getTranslations('name'),
            'description' => $this->getTranslations('description'),
            'active' => $this->active,
            // P1-31 (D1)
            'code' => $this->code,
            'service_class' => $this->service_class,
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->getTranslations('name'),
                'active' => $category->active,
                'sort_order' => $category->sort_order,
            ])->values()),
            // P1-31 (D1a): the sites that offer it.
            'site_ids' => $this->whenLoaded('sites', fn () => $this->sites->pluck('id')->values()),
            // Everyone who works in it: department_user, plus the legacy users.department_id.
            'users_count' => $this->whenLoaded('assignedUsers', fn () => $this->assignedUsers->pluck('id')
                ->merge($this->users->pluck('id'))->unique()->count()),
        ];
    }
}
