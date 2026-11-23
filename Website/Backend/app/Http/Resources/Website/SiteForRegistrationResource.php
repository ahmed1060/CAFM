<?php

namespace App\Http\Resources\Website;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteForRegistrationResource extends JsonResource
{
    /**
     * Lightweight site payload for registration "Select Site" step (no auth required).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $name = $this->getTranslation('name', app()->getLocale()) ?? $this->getTranslation('name', 'en') ?? $this->name;
        $address = $this->getTranslation('address', app()->getLocale()) ?? $this->getTranslation('address', 'en');

        return [
            'id' => $this->id,
            'name' => $name,
            'city' => $this->city,
            'address' => $address,
            'admin_name' => $this->whenLoaded('manager', fn () => $this->manager?->full_name),
        ];
    }
}
