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
 *
 * 1. The site's own SLA for the service type and priority.
 * 2. Otherwise the company's default SLA for the priority.
 * 3. Otherwise no SLA: the work order has no targets and reports show it as "No SLA".
 *
 * Today the site SLA is keyed by service type (the old name for department, decision D1).
 * When P1-31 keys it by department, keep step 2 (owner, 15 Dec): a department with no SLA
 * at the site still falls back to the company default for the priority.
 */
final class SlaLookup
{
    public static function find(WorkOrder $workOrder): SiteServiceSla|CompanyDefaultSla|null
    {
        $sla = SiteServiceSla::query()
            ->where('site_id', $workOrder->site_id)
            ->where('service_type', $workOrder->service_type)
            ->where('priority', $workOrder->priority)
            ->first();

        if ($sla !== null) {
            return $sla;
        }

        $companyId = Site::withoutGlobalScopes()->whereKey($workOrder->site_id)->value('company_id');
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
