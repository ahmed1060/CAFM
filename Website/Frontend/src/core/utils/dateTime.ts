import moment from "moment";

const EMPTY = "- - -";

/**
 * A day with its hour, as the server sends it: "2026-12-30 12:44:38", or ISO 8601 with its offset.
 * Some replies are already words for people ("3 days ago", "20 Dec 2026"): those stay as they are,
 * until the server sends every time one way (row 12 of docs/v2/GENERAL-FEATURES.md).
 */
const A_TIME = /^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/;

/** Every time on the screens is written one way, whatever the language. */
export function formatDateTime(value: string | null | undefined, format = "YYYY-MM-DD HH:mm"): string {
  if (!value) return EMPTY;
  if (!A_TIME.test(value)) return value;
  const at = moment(value);
  return at.isValid() ? at.format(format) : value;
}

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
  ["year", 31_536_000],
  ["month", 2_592_000],
  ["week", 604_800],
  ["day", 86_400],
  ["hour", 3_600],
  ["minute", 60],
];

/** "2 days ago", in the language of the screen. A count, never "yesterday": it counts hours, not calendar days. */
export function timeAgo(value: string | null | undefined, language: string, now = Date.now()): string {
  const at = moment(value ?? null);
  if (!at.isValid()) return EMPTY;
  const seconds = Math.round((at.valueOf() - now) / 1000);
  const words = new Intl.RelativeTimeFormat(language, { numeric: "always" });
  const [unit, size] = UNITS.find(([, length]) => Math.abs(seconds) >= length) ?? ["second", 1];
  return words.format(Math.trunc(seconds / size), unit);
}
