import moment from "moment";

const EMPTY = "- - -";

/**
 * The API sends a time as ISO 8601 with its offset (docs/v2/API-STANDARDS.md); a notification sent
 * live is still "2026-12-30 12:44:38". Anything else (a day, words) stays as it is.
 */
const A_TIME = /^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}/;

/** Every time on the screens is written one way, whatever the language. */
export function formatDateTime(value: string | null | undefined, format = "YYYY-MM-DD HH:mm"): string {
  if (!value) return EMPTY;
  if (!A_TIME.test(value)) return value;
  const at = moment(value);
  return at.isValid() ? at.format(format) : value;
}

/**
 * The day and hour as the server's clock had them. For a time that people type and the form sends
 * back as they typed it (an incident): it must not move with the browser's time zone.
 */
export function serverClock(value: string | null | undefined): { date: string; time: string } {
  const at = moment.parseZone(value ?? null);
  return at.isValid() ? { date: at.format("YYYY-MM-DD"), time: at.format("HH:mm") } : { date: "", time: "" };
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
