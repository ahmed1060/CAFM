<?php

namespace App\Services\Industrial;

use App\Enums\AssetStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial, S2 (CLS-09, docs/v7/S2-machines-on-work-orders.md, owner's answers Q1-Q3):
 * an asset's status and maintenance dates follow its work orders.
 *
 * - Under Maintenance while one of its work orders is In progress or On hold; back to Operational
 *   when none is left. Offline and Critical are set by a person and never overwritten.
 * - Last maintenance = completion date of its latest PPM. Next maintenance = due date of its earliest
 *   open PPM, an overdue one included.
 * - An asset with no PPM work order keeps the dates typed in its form or template.
 *
 * V7-TEMP(P1-25): called from WorkOrderObserver for now. When Phase 1's work-order state machine
 * (P1-25) is merged in, call refresh() from its transitions instead and drop the observer.
 */
class AssetMaintenanceState
{
    /** Statuses that mean someone is working on the asset now. */
    public const ACTIVE_WORK = [
        WorkOrderStatusEnum::IN_PROGRESS,
        WorkOrderStatusEnum::ON_HOLD,
    ];

    /** Statuses a person may set; Under Maintenance comes from work orders only. */
    public const MANUAL_STATUSES = [
        AssetStatusEnum::OPERATIONAL,
        AssetStatusEnum::OFFLINE,
        AssetStatusEnum::CRITICAL,
    ];

    /**
     * Work the status and the dates out again and save them if they changed (quietly: no system
     * log entry and no updated_at change, as nobody edited the asset).
     */
    public function refresh(?int $assetId): void
    {
        if (! $assetId) {
            return;
        }

        $asset = Asset::query()->find($assetId);
        if (! $asset) {
            return;
        }

        $changes = [];

        $status = $asset->status !== null ? (int) $asset->status : null;
        $working = $this->workOrders($asset)
            ->whereIn('status', self::ACTIVE_WORK)
            ->whereNull('completed_at')
            ->exists();
        if ($working && ($status === null || $status === AssetStatusEnum::OPERATIONAL)) {
            $changes['status'] = AssetStatusEnum::UNDER_MAINTENANCE;
        } elseif (! $working && $status === AssetStatusEnum::UNDER_MAINTENANCE) {
            $changes['status'] = AssetStatusEnum::OPERATIONAL;
        }

        if ($this->hasPpm($asset)) {
            $last = $this->lastCompletedPpm($asset);
            if ($last) {
                $changes['last_maintenance_date'] = $last->completed_at->toDateString();
            }
            $changes['next_maintenance_date'] = $this->nextOpenPpm($asset)?->ppm_due_date?->toDateString();
        }

        $changes = array_filter(
            $changes,
            fn ($value, $key) => $this->differs($asset, $key, $value),
            ARRAY_FILTER_USE_BOTH
        );

        if ($changes !== []) {
            $asset->timestamps = false;
            $asset->forceFill($changes)->saveQuietly();
        }
    }

    /**
     * The latest completed PPM work order of the asset (shared with the mobile QR scan).
     */
    public function lastCompletedPpm(Asset $asset): ?WorkOrder
    {
        return $this->workOrders($asset)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('completed_at')
            ->with('ppmPlan:id,name')
            ->latest('completed_at')
            ->first();
    }

    /**
     * The open PPM work order due first, an overdue one included (shared with the mobile QR scan).
     */
    public function nextOpenPpm(Asset $asset): ?WorkOrder
    {
        return $this->workOrders($asset)
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNull('completed_at')
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNotNull('ppm_due_date')
            ->with('ppmPlan:id,name')
            ->oldest('ppm_due_date')
            ->first();
    }

    /**
     * Refuse what the work orders decide when it is sent by hand (create or update of an asset).
     *
     * @param  array<string, mixed>  $data  validated request data
     *
     * @throws ValidationException
     */
    public function guardManualFields(array $data, ?Asset $existing = null): void
    {
        $errors = [];

        if (array_key_exists('status', $data) && $data['status'] !== null && $data['status'] !== '') {
            $status = (int) $data['status'];
            $current = $existing?->status !== null ? (int) $existing->status : null;

            if ($status === AssetStatusEnum::UNDER_MAINTENANCE && $current !== AssetStatusEnum::UNDER_MAINTENANCE) {
                $errors['status'] = 'Under Maintenance is set by the asset\'s work orders, not by hand.';
            } elseif (
                $existing
                && $status === AssetStatusEnum::OPERATIONAL
                && $current === AssetStatusEnum::UNDER_MAINTENANCE
                && $this->workOrders($existing)->whereIn('status', self::ACTIVE_WORK)->whereNull('completed_at')->exists()
            ) {
                $errors['status'] = 'The asset has work in progress; it goes back to Operational when that work is closed.';
            }
        }

        if ($existing && $this->hasPpm($existing)) {
            foreach (['last_maintenance_date', 'next_maintenance_date'] as $field) {
                if (array_key_exists($field, $data) && $this->differs($existing, $field, $data[$field])) {
                    $errors[$field] = 'This date comes from the asset\'s PPM work orders.';
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function workOrders(Asset $asset): Builder
    {
        return WorkOrder::query()->where('asset_id', $asset->id);
    }

    private function hasPpm(Asset $asset): bool
    {
        return $this->workOrders($asset)->where('work_order_type', WorkOrderTypeEnum::PPM)->exists();
    }

    private function differs(Asset $asset, string $key, mixed $value): bool
    {
        $current = $asset->{$key};
        if ($current instanceof \DateTimeInterface) {
            $current = $current->format('Y-m-d');
        }
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d');
        }
        if ($value !== null && $value !== '' && in_array($key, ['last_maintenance_date', 'next_maintenance_date'], true)) {
            $value = substr((string) $value, 0, 10);
        }

        return (string) ($current ?? '') !== (string) ($value ?? '');
    }
}
