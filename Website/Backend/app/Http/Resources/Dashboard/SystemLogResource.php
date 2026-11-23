<?php

namespace App\Http\Resources\Dashboard;

use App\Enums\NotificationChannelsEnum;
use App\Enums\SystemLogAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SystemLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $action = $this->action;

        $actorPayload = $this->resolveActorPayload();

        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'action' => $action,
            'title' => __('system_logs.actions.'.$action),
            'description' => $this->resolveDescription(),
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'metadata' => $this->metadata,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'actor_type' => $this->actor_type,
            'actor_id' => $this->actor_id,
            // Normalized performer (always present; "System" when actor is null).
            'performed_by' => $actorPayload,
            'site_id' => $this->site_id,
            'company_id' => $this->company_id,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{id: int|null, name: string, email: string|null, role: string|null, is_system: bool}
     */
    private function resolveActorPayload(): array
    {
        $a = $this->whenLoaded('actor') ? $this->actor : null;

        if (! $a) {
            return [
                'id' => null,
                'name' => 'System',
                'email' => null,
                'role' => 'system',
                'is_system' => true,
            ];
        }

        $role = null;
        if (method_exists($a, 'roles')) {
            $role = $a->roles?->first()?->name;
        }

        return [
            'id' => $a->id ?? null,
            'name' => (string) ($a->full_name ?? $a->name ?? ''),
            'email' => $a->email ?? null,
            'role' => $role,
            'is_system' => false,
        ];
    }

    private function resolveDescription(): ?string
    {
        $action = (string) ($this->action ?? '');
        $new = is_array($this->new_values) ? $this->new_values : [];
        $meta = is_array($this->metadata) ? $this->metadata : [];

        // Standard escape hatch: if caller explicitly stored a detail.
        if (isset($meta['detail']) && is_string($meta['detail']) && trim($meta['detail']) !== '') {
            return trim($meta['detail']);
        }

        if ($action === SystemLogAction::WORK_ORDER_CREATED) {
            $desc = $new['description'] ?? null;
            if (is_string($desc) && trim($desc) !== '') {
                return 'Submitted new work order: ' . trim($desc);
            }

            return null;
        }

        if ($action === SystemLogAction::WORK_ORDER_ASSIGNED) {
            $assignedBy = $meta['assigned_by'] ?? null;
            if ($assignedBy !== null) {
                return 'Work order assigned.';
            }

            return null;
        }

        if ($action === SystemLogAction::WORK_ORDER_PENDING_REVIEW) {
            $notes = $meta['notes'] ?? null;
            if (is_string($notes) && trim($notes) !== '') {
                return 'Work completed, awaiting manager review. Notes: ' . trim($notes);
            }

            return 'Work completed, awaiting manager review.';
        }

        if ($action === SystemLogAction::WORK_ORDER_SLA_RESUMED) {
            $frozen = $meta['frozen_minutes'] ?? null;
            if (is_numeric($frozen)) {
                return 'Resolution SLA timer resumed - Frozen duration: ' . (int) $frozen . ' minutes';
            }

            return 'Resolution SLA timer resumed.';
        }

        if ($action === SystemLogAction::NOTIFICATION_CREATED) {
            $title = $new['title'] ?? null;
            $titleText = null;
            if (is_array($title)) {
                $titleText = (string) ($title['en'] ?? $title['ar'] ?? '');
            } elseif (is_string($title)) {
                $titleText = $title;
            }

            $delivery = is_array($new['delivery_statuses'] ?? null) ? $new['delivery_statuses'] : [];
            $emailOk = ($delivery[(string) NotificationChannelsEnum::EMAIL] ?? null);
            $pushOk = ($delivery[(string) NotificationChannelsEnum::APP] ?? null);

            $parts = [];
            if ($emailOk === true) {
                $parts[] = 'Email notification sent';
            }
            if ($pushOk === true) {
                $parts[] = 'Web notification sent';
            }

            $base = $parts !== [] ? implode(' & ', $parts) : 'Notification created';

            if (is_string($titleText) && trim($titleText) !== '') {
                return $base . ': ' . trim($titleText);
            }

            return $base . '.';
        }

        return null;
    }
}
