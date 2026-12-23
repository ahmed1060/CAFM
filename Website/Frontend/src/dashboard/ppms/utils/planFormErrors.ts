import { isAxiosError } from "axios";

export type PlanFormErrorField = "next_due" | "asset_ids" | "site_id" | "checklist_ids";

/**
 * P1-34: the server's 422 field errors for the PPM plan form, keyed by the form field
 * that should show them. The server calls the start date `start_date` while the form
 * sends `next_due`, and it can report one asset as `asset_ids.N`.
 */
export function planFormFieldErrors(
  error: unknown,
): Partial<Record<PlanFormErrorField, string>> {
  if (!isAxiosError(error) || error.response?.status !== 422) return {};
  const errors = (error.response.data as { errors?: unknown } | undefined)?.errors;
  if (!errors || typeof errors !== "object") return {};

  const result: Partial<Record<PlanFormErrorField, string>> = {};
  for (const [key, value] of Object.entries(errors as Record<string, unknown>)) {
    const message = Array.isArray(value) ? value[0] : value;
    if (typeof message !== "string" || message === "") continue;

    let field: PlanFormErrorField | null = null;
    if (key === "start_date" || key === "next_due") field = "next_due";
    else if (key === "asset_ids" || key.startsWith("asset_ids.")) field = "asset_ids";
    else if (key === "site_id") field = "site_id";
    // A running-hours or calendar-limit plan needs a checklist (owner decision, Dec 22).
    else if (key === "checklist_ids" || key.startsWith("checklist_ids.")) field = "checklist_ids";

    if (field && !result[field]) result[field] = message;
  }
  return result;
}

/** An Active plan (status 1) needs a start date; other statuses may leave it empty. */
export function planNeedsStartDate(status: number | string | undefined): boolean {
  return Number(status) === 1;
}
