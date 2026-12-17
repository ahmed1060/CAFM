<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\UserStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupervisorTeamMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'initials' => $this->initials(),
            'avatar_url' => $this->avatar_url,
            'title' => $this->department
                ? $this->department->getTranslations('name')
                : [
                    'en' => 'Technician',
                    'ar' => 'فني',
                ],
            // P1-42 (WO-10): every department of the technician; `title` stays for older apps.
            'departments' => DepartmentSummaryResource::collection($this->resource->allDepartments())->resolve(),
            'site' => $this->whenLoaded('supervisorSite', function () {
                if (! $this->supervisorSite) {
                    return null;
                }

                return [
                    'name' => $this->supervisorSite->getTranslations('name'),
                ];
            }),
            'status' => $this->status,
            'status_label' => UserStatusEnum::labels()[$this->status] ?? null,
            'active_tasks_count' => (int) ($this->active_tasks_count ?? 0),
        ];
    }

    private function initials(): string
    {
        $first = trim((string) $this->first_name);
        $last = trim((string) $this->last_name);

        if ($first !== '' && $last !== '') {
            return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
        }

        if ($first !== '') {
            $len = mb_strlen($first);

            return mb_strtoupper(mb_substr($first, 0, min(2, $len)));
        }

        return '?';
    }
}
