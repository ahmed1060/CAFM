<?php

namespace App\Http\Resources\Dashboard;

use App\Models\User;
use App\Support\ApiTime;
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
        // P1-39 (PERF-02): loaded once and reused when the caller eager-loaded them already.
        $user->loadMissing(['roles.permissions', 'permissions']);

        $currentSite = $this->relationLoaded('currentSiteById') ? $this->currentSiteById : null;

        $currentSitePayload = null;
        if ($currentSite) {
            $currentSitePayload = [
                'id' => $currentSite->id,
                'name' => $currentSite->name,
                'company' => $currentSite->relationLoaded('company')
                    ? CompanyResource::make($currentSite->company)
                    : null,
            ];
        }

        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'current_site_id' => $this->current_site_id,
            'current_site' => $currentSitePayload,
            'department_id' => $this->department_id,
            'department_ids' => $this->relationLoaded('assignedDepartments')
                ? $this->assignedDepartments->pluck('id')->map(fn ($id) => (int) $id)->values()->all()
                : ($this->department_id !== null ? [(int) $this->department_id] : []),
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'web_access' => $this->web_access,
            'mobile_access' => $this->mobile_access,
            'role' => $user->getRoleNames()->first(),
            'roles' => $user->getRoleNames()->values()->all(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            'sites' => $this->whenLoaded('assignedSites', fn () => SiteSummaryResource::collection($this->assignedSites)),
            'departments' => $this->whenLoaded('assignedDepartments', fn () => DepartmentSummaryResource::collection($this->assignedDepartments)),
            'department_name' => $this->whenLoaded('department', function () {
                if (! $this->department) {
                    return ['en' => '', 'ar' => ''];
                }

                $translations = $this->department->getTranslations('name');

                return [
                    'en' => (string) ($translations['en'] ?? ''),
                    'ar' => (string) ($translations['ar'] ?? ''),
                ];
            }),
            'active_corrective_work_orders' => $this->when(isset($this->active_corrective_work_orders), (int) $this->active_corrective_work_orders),
            'total_corrective_work_orders' => $this->when(isset($this->total_corrective_work_orders), (int) $this->total_corrective_work_orders),
            'completed_corrective_work_orders' => $this->when(isset($this->completed_corrective_work_orders), (int) $this->completed_corrective_work_orders),
            'corrective_completion_rate' => $this->when(isset($this->corrective_completion_rate), (int) $this->corrective_completion_rate),
            'recent_activity' => $this->whenLoaded(
                'recentActivity',
                fn () => UserRecentActivityResource::collection($this->recentActivity)
            ),
            'performance' => $this->when(
                isset($this->completed_tickets) || isset($this->active_tickets) || isset($this->overdue_tickets) || isset($this->avg_response_time),
                fn () => [
                    'completed_tickets' => (int) ($this->completed_tickets ?? 0),
                    'active_tickets' => (int) ($this->active_tickets ?? 0),
                    'overdue_tickets' => (int) ($this->overdue_tickets ?? 0),
                    'avg_response_time_minutes' => (int) ($this->avg_response_time_minutes ?? 0),
                    'avg_response_time_display' => (string) ($this->avg_response_time_display ?? '0m'),
                    'avg_response_time_hours' => (float) ($this->avg_response_time_hours ?? 0),
                    'avg_response_time' => (string) ($this->avg_response_time ?? '0h'),
                ]
            ),
            'last_login' => $this->when(
                isset($this->last_login_at),
                ApiTime::of($this->last_login_at)
            ),
            'created_at' => ApiTime::of($this->created_at),
            'updated_at' => ApiTime::of($this->updated_at),
        ];
    }
}
