<?php

namespace App\Http\Resources\Website;

use App\Enums\PermissionEnum;
use App\Models\User;
use App\Support\NotificationSettings;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;
        $assignedPermissions = $user->getAllPermissions()->pluck('name')->values()->all();

        if ($user->isSuperAdmin()) {
            $assignedPermissions = array_values(array_unique(array_merge(
                ['view system logs'],
                ['onboarding'],
                PermissionEnum::all(),
                self::additionalProfilePermissions()
            )));
        }

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'role' => $user->getRoleNames()->first(),
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $assignedPermissions,
            'site' => [
                'id' => $this->whenLoaded('site', fn () => $this->site->id),
                'name' => $this->whenLoaded('site', fn () => $this->site->name),
            ],
            'current_site_id' => $this->current_site_id,
            'two_factor_verified' => $this->two_factor_verified_at !== null,
            'current_site' => $this->whenLoaded('currentSiteById', function () {
                if (! $this->currentSiteById) {
                    return null;
                }

                $site = $this->currentSiteById;
                $company = $site->relationLoaded('company') ? $site->company : null;

                $companyPayload = null;
                if ($company) {
                    $defaults = NotificationSettings::defaults();
                    $raw = is_array($company->notification_settings) ? $company->notification_settings : [];
                    $notificationSettings = array_merge($defaults, array_intersect_key($raw, $defaults));

                    $companyPayload = [
                        'id' => $company->id,
                        'name' => $company->name,
                        'contact_email' => $company->contact_email,
                        'contact_phone' => $company->contact_phone,
                        'procurement_email' => $company->procurement_email,
                        'notification_settings' => $notificationSettings,
                        'two_factor_required' => (bool) ($company->two_factor_required ?? false),
                    ];
                }

                return [
                    'id' => $site->id,
                    'name' => $site->name,
                    'company' => $companyPayload,
                ];
            }),
        ];
    }

    /**
     * Permissions used by modules not yet represented in {@see PermissionEnum::all()} (e.g. sites CRUD).
     *
     * @return list<string>
     */
    private static function additionalProfilePermissions(): array
    {
        return [
            'sites.view_list',
            'sites.view_details',
            'sites.create',
            'sites.edit',
            'sites.delete',
            'sites.configure_settings',
        ];
    }
}
