<?php

namespace App\Http\Resources\Dashboard;

use App\Models\Asset;
use App\Models\WorkOrder;
use App\Support\ApiTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SystemLog
 */
class UserRecentActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $action = $this->action;

        return [
            'id' => $this->id,
            'action' => $action,
            'title' => __('system_logs.actions.'.$action),
            'detail' => $this->resolveActivityDetail(),
            'created_at' => ApiTime::ago($this->created_at),
        ];
    }

    private function resolveActivityDetail(): ?string
    {
        $subjectType = $this->subject_type;
        $new = is_array($this->new_values) ? $this->new_values : [];
        $old = is_array($this->old_values) ? $this->old_values : [];
        $meta = is_array($this->metadata) ? $this->metadata : [];

        if ($subjectType === WorkOrder::class) {
            $wo = $new['wo_number'] ?? $old['wo_number'] ?? null;
            $description = $new['description'] ?? $old['description'] ?? null;

            if ((! is_string($description) || trim($description) === '') && $this->subject_id) {
                $workOrder = WorkOrder::withTrashed()->find($this->subject_id);
                if ($workOrder) {
                    $wo = $wo ?? $workOrder->wo_number;
                    $description = $workOrder->description;
                }
            }

            $woText = ($wo !== null && $wo !== '') ? (string) $wo : null;
            $descText = (is_string($description) && trim($description) !== '') ? trim($description) : null;

            if ($woText && $descText) {
                return $woText . ' - ' . $descText;
            }

            return $descText ?? $woText;
        }

        if ($subjectType === Asset::class) {
            $serial = $new['serial_number'] ?? $old['serial_number'] ?? null;
            if ($serial !== null && $serial !== '') {
                return (string) $serial;
            }
            $name = $new['name'] ?? $old['name'] ?? null;
            if (is_array($name)) {
                return (string) ($name['en'] ?? $name['ar'] ?? reset($name) ?? '');
            }

            return null;
        }

        if (isset($meta['detail']) && is_string($meta['detail']) && $meta['detail'] !== '') {
            return $meta['detail'];
        }

        return null;
    }
}
