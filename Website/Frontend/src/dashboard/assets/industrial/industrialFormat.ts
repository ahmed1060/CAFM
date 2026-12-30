// V7 / CAFM Industrial (S5): shared display helpers for running hours and machine-schedule PPM.
import type { TFunction } from "i18next";
import { formatDateTime } from "@/core/utils/dateTime";
import type { TranslatedName } from "./industrial.types";

export const STAFF_ROLES = ["super_admin", "admin", "site_manager", "supervisor"];

export type PpmState = "due" | "due_soon" | "ok" | "not_started";

export const STATE_COLOR: Record<PpmState, string> = {
  due: "red",
  due_soon: "orange",
  ok: "green",
  not_started: "gray",
};

export function nameOf(name: TranslatedName | undefined | null, lang: "en" | "ar") {
  return name?.[lang] || name?.en || "";
}

export function formatHours(value: number | null | undefined) {
  if (value === null || value === undefined) return "—";
  return Number(value).toLocaleString("en-US", { maximumFractionDigits: 1 });
}

/** "10,009 h", in the language of the screen */
export function hoursText(t: TFunction, value: number) {
  return t("industrial.schedule.every_hours", { value: formatHours(value) });
}

export function formatDate(value: string | null | undefined) {
  return value ? formatDateTime(value, "YYYY-MM-DD") : "—";
}

const UNIT_KEYS: Record<number, string> = { 1: "days", 2: "weeks", 3: "months", 4: "quarters", 5: "years" };

/** "500 h", "6 months", "500 h or 1 month" */
export function intervalText(
  t: TFunction,
  row: { hours_interval: number | null; calendar_every: number | null; frequency: number },
) {
  const parts: string[] = [];
  if (row.hours_interval) parts.push(hoursText(t, row.hours_interval));
  if (row.calendar_every) {
    parts.push(t(`industrial.schedule.units.${UNIT_KEYS[row.frequency] ?? "months"}`, { count: row.calendar_every }));
  }
  return parts.join(t("industrial.schedule.or"));
}
