<?php

namespace App\Support;

use App\Models\CompanyDefaultSla;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\WorkOrder;
use Carbon\Carbon;
use DateTimeInterface;

/**
 * P1-29 (WO-05, INT-10): where a work order's SLA comes from.
 * P1-31 (D1): the site SLA is set per department.
 *
 * 1. The site's own SLA for the work order's department and priority.
 * 2. Otherwise the company's default SLA for the priority (kept, owner 15 Dec).
 * 3. Otherwise no SLA: the work order has no targets and reports show it as "No SLA".
 *
 * A work order with no department yet (PPM until P1-32) uses the company department that its
 * old service type maps to (LegacyServiceTypes), without creating anything.
 */
final class SlaLookup
{
    public static function find(WorkOrder $workOrder): SiteServiceSla|CompanyDefaultSla|null
    {
        $companyId = Site::withoutGlobalScopes()->whereKey($workOrder->site_id)->value('company_id');

        $departmentId = $workOrder->department_id;
        if ($departmentId === null && $companyId !== null && $workOrder->service_type !== null) {
            $departmentId = LegacyServiceTypes::departmentId((int) $companyId, (int) $workOrder->service_type, create: false);
        }

        if ($departmentId !== null) {
            $sla = SiteServiceSla::query()
                ->where('site_id', $workOrder->site_id)
                ->where('department_id', $departmentId)
                ->where('priority', $workOrder->priority)
                ->first();

            if ($sla !== null) {
                return $sla;
            }
        }

        if ($companyId === null) {
            return null;
        }

        return CompanyDefaultSla::query()
            ->where('company_id', $companyId)
            ->where('priority', $workOrder->priority)
            ->first();
    }

    /**
     * Response and resolution targets counted from $from (default: now).
     *
     * @return array{target_response_at: ?Carbon, target_resolution_at: ?Carbon}
     */
    public static function targets(WorkOrder $workOrder, ?DateTimeInterface $from = null): array
    {
        $sla = self::find($workOrder);
        if ($sla === null) {
            return ['target_response_at' => null, 'target_resolution_at' => null];
        }

        $start = $from !== null ? Carbon::instance($from) : Carbon::now();
        $site = Site::withoutGlobalScopes()->find($workOrder->site_id);

        if (self::isDuringWorkingHours($site, $start)) {
            $response = $sla->response_time_during_minutes;
            $resolution = $sla->resolution_time_during_minutes;
        } else {
            $response = $sla->response_time_after_minutes;
            $resolution = $sla->resolution_time_after_minutes;
        }

        return [
            'target_response_at' => $start->copy()->addMinutes((int) $response),
            'target_resolution_at' => $start->copy()->addMinutes((int) $resolution),
        ];
    }

    public static function isDuringWorkingHours(?Site $site, DateTimeInterface $when): bool
    {
        if (! $site || ! $site->working_hours_start || ! $site->working_hours_end) {
            return true;
        }

        $time = $when->format('H:i:s');
        $start = $site->working_hours_start;
        $end = $site->working_hours_end;

        if (strcmp($start, $end) <= 0) {
            return $time >= $start && $time <= $end;
        }

        return $time >= $start || $time <= $end;
    }
}
