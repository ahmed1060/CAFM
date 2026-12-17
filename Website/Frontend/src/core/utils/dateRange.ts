import moment from "moment";

/** The longest custom date range the server accepts (DashboardDateRange::MAX_MONTHS, P1-39). */
export const MAX_RANGE_MONTHS = 24;

/**
 * True when the range covers more than MAX_RANGE_MONTHS months, the same test the server
 * applies before it answers 422 (start + 24 months must not fall before the end day).
 */
export function isRangeTooLong(
  startDate: string,
  endDate: string,
  maxMonths: number = MAX_RANGE_MONTHS,
): boolean {
  if (!startDate || !endDate) return false;
  const start = moment(startDate, "YYYY-MM-DD").startOf("day");
  const end = moment(endDate, "YYYY-MM-DD").startOf("day");
  if (!start.isValid() || !end.isValid()) return false;
  return start.clone().add(maxMonths, "months").isBefore(end);
}
