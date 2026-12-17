// P1-29 (WO-05, INT-10): a company's default SLA per priority.
// It is used when a site has no SLA of its own for a request's priority.
// A priority left off means "No SLA" for that priority.

export const SLA_PRIORITIES = [1, 2, 3, 4] as const;

export const SLA_MINUTE_FIELDS = [
  "response_time_during_minutes",
  "resolution_time_during_minutes",
  "response_time_after_minutes",
  "resolution_time_after_minutes",
] as const;

export type SlaMinuteField = (typeof SLA_MINUTE_FIELDS)[number];

export type DefaultSlaApiRow = { priority: number } & Record<SlaMinuteField, number>;

export interface DefaultSlaFormRow {
  priority: number;
  enabled: boolean;
  values: Record<SlaMinuteField, string>;
}

const emptyValues = (): Record<SlaMinuteField, string> => ({
  response_time_during_minutes: "",
  resolution_time_during_minutes: "",
  response_time_after_minutes: "",
  resolution_time_after_minutes: "",
});

/** One row per priority; a priority the company has no default for starts switched off. */
export function defaultSlaFormRows(api?: DefaultSlaApiRow[] | null): DefaultSlaFormRow[] {
  return SLA_PRIORITIES.map((priority) => {
    const row = api?.find((item) => Number(item.priority) === priority);
    if (!row) return { priority, enabled: false, values: emptyValues() };
    const values = emptyValues();
    for (const field of SLA_MINUTE_FIELDS) {
      values[field] = row[field] == null ? "" : String(row[field]);
    }
    return { priority, enabled: true, values };
  });
}

function isWholeMinutes(value: string): boolean {
  return /^\d+$/.test(value.trim()) && Number(value) >= 1;
}

/** Errors keyed "<priority>.<field>". Only switched-on rows are checked. */
export function defaultSlaErrors(rows: DefaultSlaFormRow[]): Record<string, string> {
  const errors: Record<string, string> = {};
  for (const row of rows) {
    if (!row.enabled) continue;
    for (const field of SLA_MINUTE_FIELDS) {
      if (!isWholeMinutes(row.values[field])) errors[`${row.priority}.${field}`] = "min_one";
    }
  }
  return errors;
}

/** The PUT body: switched-off priorities are left out, which clears them on the server. */
export function defaultSlaPayload(rows: DefaultSlaFormRow[]): { slas: DefaultSlaApiRow[] } {
  return {
    slas: rows
      .filter((row) => row.enabled)
      .map((row) => ({
        priority: row.priority,
        response_time_during_minutes: Number(row.values.response_time_during_minutes),
        resolution_time_during_minutes: Number(row.values.resolution_time_during_minutes),
        response_time_after_minutes: Number(row.values.response_time_after_minutes),
        resolution_time_after_minutes: Number(row.values.resolution_time_after_minutes),
      })),
  };
}

/**
 * Who sees the card: the super admin and a company admin can change it,
 * a site manager can read it (same rule as the server). Anyone else doesn't see it.
 */
// Who may see or change it comes from the default_sla.* permissions, not the role.
export function defaultSlaAccess(
  permissions?: readonly string[] | null,
): "edit" | "view" | null {
  if (permissions?.includes("default_sla.edit")) return "edit";
  if (permissions?.includes("default_sla.view")) return "view";
  return null;
}
