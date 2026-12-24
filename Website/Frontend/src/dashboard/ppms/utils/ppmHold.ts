import moment from "moment";
import type { PpmHoldReason } from "../types/ppms.types";

/** The hold reasons, in the order the form shows them. Spare part is the only one that stops time at once (CC-23). */
export const PPM_HOLD_REASONS: PpmHoldReason[] = [
  "spare_part",
  "production",
  "site_access",
  "contractor",
  "other",
];

/** A hold can run at most this many days (the backend checks the same limit). */
export const PPM_HOLD_MAX_DAYS = 90;

const LOCAL_FORMAT = "YYYY-MM-DDTHH:mm";

/** Bounds for a datetime-local input: from now to 90 days ahead. */
export function holdTimeBounds() {
  return {
    min: moment().format(LOCAL_FORMAT),
    max: moment().add(PPM_HOLD_MAX_DAYS, "days").format(LOCAL_FORMAT),
  };
}

/** datetime-local value (the user's own time) to an ISO time for the API. */
export function localToIso(value: string): string {
  return moment(value, LOCAL_FORMAT).toISOString();
}

export function formatHoldTime(value: string | null | undefined): string {
  return value ? moment(value).format("YYYY-MM-DD, h:mm A") : "-";
}

/** Minutes as "2 h 30 min". */
export function formatMinutes(minutes: number): string {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  if (h && m) return `${h} h ${m} min`;
  if (h) return `${h} h`;
  return `${m} min`;
}
