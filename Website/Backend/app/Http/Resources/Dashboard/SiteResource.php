<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteResource extends JsonResource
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
            'site_code' => $this->site_code,
            'company_id' => $this->company_id,
            'company' => CompanyResource::make($this->whenLoaded('company')),

            // Basic Information
            'name' => $this->getTranslations('name'),
            'client_name' => $this->getTranslations('client_name'),
            'site_type' => $this->site_type,
            'site_domain' => (int) ($this->site_domain ?? \App\Enums\SiteDomainEnum::DEFAULT),
            'status' => $this->status,

            // Location
            'address' => $this->getTranslations('address'),
            'city' => $this->city,
            'country' => $this->country,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'qr_scan_radius_meters' => $this->qr_scan_radius_meters ?? 100,
            // V7 / CAFM Industrial (S2, decision M2)
            'require_machine_scan' => (bool) ($this->require_machine_scan ?? false),

            // Site Manager (from relation)
            'site_manager_id' => $this->site_manager_id,
            'manager' => $this->whenLoaded('manager', function () {
                return [
                    'id' => $this->manager->id,
                    'full_name' => $this->manager->full_name,
                    'email' => $this->manager->email,
                    'phone' => $this->manager->phone,
                ];
            }),

            // SLA Configuration
            'contract_type' => $this->contract_type,
            'working_hours_type' => $this->working_hours_type,
            'working_hours_start' => $this->working_hours_start ? (is_string($this->working_hours_start) ? $this->working_hours_start : $this->working_hours_start->format('H:i')) : null,
            'working_hours_end' => $this->working_hours_end ? (is_string($this->working_hours_end) ? $this->working_hours_end : $this->working_hours_end->format('H:i')) : null,

            // Computed counts
            'zones_count' => $this->when(isset($this->zones_count) || $this->relationLoaded('zones'), fn () => $this->zones_count ?? $this->zones->count()),
            'users_count' => $this->when(isset($this->users_count) || $this->relationLoaded('users'), fn () => $this->users_count ?? $this->users->count()),
            'assets_count' => $this->when(isset($this->assets_count), fn () => $this->assets_count),
            'building_count' => $this->when(isset($this->building_count), fn () => $this->building_count),
            'active_assets_count' => $this->when(isset($this->active_assets_count), fn () => $this->active_assets_count),
            'employees_count' => $this->when(isset($this->employees_count), fn () => $this->employees_count),
            'open_requests_count' => $this->when(isset($this->open_requests_count), fn () => $this->open_requests_count),
            'overdue_ppm_count' => $this->when(isset($this->overdue_ppm_count), fn () => $this->overdue_ppm_count),

            // P1-27: set only on archived sites (super admin archive list).
            'archived_at' => ApiTime::of($this->archived_at),
            'archived_by' => $this->archived_by === null ? null : [
                'id' => $this->archived_by,
                'name' => $this->archivedBy?->full_name,
            ],
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
