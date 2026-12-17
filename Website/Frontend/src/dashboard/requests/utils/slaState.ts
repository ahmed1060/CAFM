import type { SLAMetricsType } from "../types/requests.types";

// P1-29 (INT-10): a request with no SLA target is "No SLA", not "Not met".
// A request with a target but no result yet (no response, not finished) is "Pending".
export type SlaState = "no_sla" | "pending" | "met" | "missed";

export function slaState(metrics?: SLAMetricsType | null): SlaState {
  if (!metrics || metrics.expected_minutes == null) return "no_sla";
  if (metrics.met == null) return "pending";
  return metrics.met ? "met" : "missed";
}

export const slaStateColor: Record<SlaState, string> = {
  no_sla: "gray",
  pending: "blue",
  met: "green",
  missed: "red",
};

/** "15 min", or a dash when the server sent no number. */
export function slaMinutes(value: number | null | undefined, unit: string): string {
  return value == null ? "—" : `${value} ${unit}`;
}
