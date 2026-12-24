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

export function dueDaysFor(frequency: number | string | null | undefined): DueDays {
  return DUE_DAYS[Number(frequency)] ?? DUE_DAYS[5];
}

/**
 * The last day a PPM is on time, for showing to people. The server keeps the deadline as 12:01 AM
 * of the day after ("24 December 12:01 AM"), which reads as one day too many.
 */
export function lastDueDay(deadline: string | null | undefined, format = "DD/MM/YYYY"): string {
  const at = moment(deadline ?? null);
  return at.isValid() ? at.subtract(2, "minutes").format(format) : "- - -";
}
