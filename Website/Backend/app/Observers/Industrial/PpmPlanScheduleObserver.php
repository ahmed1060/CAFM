<?php

namespace App\Observers\Industrial;

use App\Models\PpmPlan;
use App\Services\Industrial\RunningHoursSchedule;

/**
 * V7 / CAFM Industrial, S4: a machine-schedule plan (hours_interval or calendar_every set) never
 * carries a next_due, so the classic generator (ppm:generate-work-orders) never picks it; when its
 * intervals change, every machine's due point is worked out again.
 */
class PpmPlanScheduleObserver
{
    private const SCHEDULE_FIELDS = ['hours_interval', 'calendar_every', 'frequency', 'start_date', 'status'];

    public function __construct(private RunningHoursSchedule $schedule)
    {
    }

    public function saving(PpmPlan $plan): void
    {
        if (RunningHoursSchedule::isMachineSchedule($plan)) {
            // The plan form sends its Start Date as next_due (see PpmPlanService::normalizeScheduleDates).
            if ($plan->next_due !== null && $plan->isDirty('next_due') && ! $plan->isDirty('start_date')) {
                $plan->start_date = $plan->next_due;
            }
            $plan->next_due = null;
        }
    }

    public function saved(PpmPlan $plan): void
    {
        if ($plan->wasRecentlyCreated || $plan->wasChanged(self::SCHEDULE_FIELDS)) {
            $this->schedule->refreshPlan($plan);
        }
    }
}
