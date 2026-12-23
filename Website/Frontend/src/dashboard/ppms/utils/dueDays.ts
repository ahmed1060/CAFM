import moment from "moment";

/**
 * "Due within (days)" of a PPM plan: how long a PPM may take once it opens. One day is the due day
 * itself, and an empty field means one day. See docs/CONCEPT-CHANGES.md, CC-1. The most days per
 * frequency repeat App\Support\PpmDueWindow, which has the last word.
 */
interface DueDays {
  max: number;
  suggested: number;
}

const DUE_DAYS: Record<number, DueDays> = {
  1: { max: 1, suggested: 1 }, // Daily
  2: { max: 7, suggested: 1 }, // Weekly
  3: { max: 30, suggested: 3 }, // Monthly
  4: { max: 90, suggested: 9 }, // Quarterly
  5: { max: 365, suggested: 36 }, // Yearly
};

/** A machine plan's schedule (V7): every N running hours, every N x the frequency, or both. */
interface MachineSchedule {
  hours?: number | string | null;
  every?: number | string | null;
}

/**
 * A plan by running hours only may allow up to a year: hours say nothing about the calendar. The
 * suggestion is a tenth of the shortest cycle, taking a machine that never stops (24 hours a day),
 * and never more than a yearly plan's.
 * See docs/v7/CONCEPT-CHANGES.md, IC-4.
 */
export function dueDaysFor(
  frequency: number | string | null | undefined,
  { hours, every }: MachineSchedule = {},
): DueDays {
  const classic = DUE_DAYS[Number(frequency)] ?? DUE_DAYS[5];
  const calendarDays = Number(every) > 0 ? Number(every) * classic.max : null;
  const hourDays = Number(hours) > 0 ? Number(hours) / 24 : null;
  if (calendarDays === null && hourDays === null) {
    return classic;
  }

  const max = calendarDays ?? DUE_DAYS[5].max;
  const shortest = Math.min(calendarDays ?? Infinity, hourDays ?? Infinity);
  const tenth = Math.max(1, Math.floor(shortest / 10));
  return { max, suggested: Math.min(max, tenth, DUE_DAYS[5].suggested) };
}

/**
 * The last day a PPM is on time, for showing to people. The server keeps the deadline as 12:01 AM
 * of the day after ("24 December 12:01 AM"), which reads as one day too many.
 */
export function lastDueDay(deadline: string | null | undefined, format = "DD/MM/YYYY"): string {
  const at = moment(deadline ?? null);
  return at.isValid() ? at.subtract(2, "minutes").format(format) : "- - -";
}
