import { formatDateTime } from "@/core/utils/dateTime";
import moment from "moment";
import type { PpmHoldReason, PpmHoldType } from "../types/ppms.types";

/** The two hold reasons (CC-23). Spare part stops time at once; "other" waits for a supervisor, and the remarks say why. */
export const PPM_HOLD_REASONS: PpmHoldReason[] = ["spare_part", "other"];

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

/** A supervisor can still approve or reject: nobody decided this hold yet (a spare part too, though its time stopped at once). */
export function holdNeedsDecision(hold: Pick<PpmHoldType, "decision">): boolean {
  return !hold.decision;
}

/** An approval needs a new end when the hold has none, or its end has passed. */
export function approvalNeedsNewEnd(hold: Pick<PpmHoldType, "expected_until">, now: Date = new Date()): boolean {
  return !hold.expected_until || !moment(hold.expected_until).isAfter(now);
}

export function formatHoldTime(value: string | null | undefined): string {
  return value ? formatDateTime(value) : "-";
}

/** Minutes as "2 h 30 min". */
export function formatMinutes(minutes: number): string {
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  if (h && m) return `${h} h ${m} min`;
  if (h) return `${h} h`;
  return `${m} min`;
}
