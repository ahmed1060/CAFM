<?php

namespace App\Http\Resources\Dashboard;

use App\Support\ApiTime;
use App\Support\NotificationSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $defaults = NotificationSettings::defaults();
        $raw = is_array($this->notification_settings) ? $this->notification_settings : [];
        $notificationSettings = array_merge($defaults, array_intersect_key($raw, $defaults));

        return [
            'id' => $this->id,
            'admin_id' => $this->admin_id,
            'two_factor_required' => (bool) ($this->two_factor_required ?? false),
            'lock_late_ppm_assignment' => (bool) ($this->lock_late_ppm_assignment ?? false),
            'name' => (string) ($this->name ?? ''),
            'type' => $this->type,
            'industry' => $this->industry,
            'headquarters' => (string) ($this->headquarters ?? ''),
            'contact_email' => $this->contact_email,
            'procurement_email' => $this->procurement_email,
            'backoffice_email' => $this->backoffice_email,
            'contact_phone' => $this->contact_phone,

            // Company Settings
            'enable_multi_site_management' => $this->enable_multi_site_management,
            'require_sla_configuration' => $this->require_sla_configuration,
            'enable_procurement_integration' => $this->enable_procurement_integration,
            'notification_settings' => $notificationSettings,

            // Company Limitations
            'max_sites' => $this->max_sites,
            'max_assets' => $this->max_assets,
            'max_users' => $this->max_users,

            // Current counts (computed from relationships)
            'sites_count' => $this->sites_count ?? $this->sites()->count(),
            'assets_count' => $this->assets_count ?? 0,
            'users_count' => $this->users_count ?? 0,

            'sites' => SiteResource::collection($this->whenLoaded('sites')),

            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }

}
