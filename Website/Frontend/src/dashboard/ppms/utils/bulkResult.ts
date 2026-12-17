/** One order that `POST /open-ppms/bulk` left as it was, and why (P1-32). */
export interface BulkFailure {
  id: number | string;
  reason: string;
}

/** The reasons the server gives, in the order they are listed to the user. */
export const BULK_FAILURE_REASONS = [
  "forbidden",
  "invalid_technician",
  "already_completed",
  "assignment_expired",
  "not_found",
  "error",
] as const;

export type BulkFailureReason = (typeof BULK_FAILURE_REASONS)[number];

/**
 * How many orders failed for each reason. A reason this app doesn't know
 * counts as "error", so a newer server never hides a failure.
 */
export function bulkFailureCounts(
  failed?: BulkFailure[] | null,
): { reason: BulkFailureReason; count: number }[] {
  const counts = new Map<BulkFailureReason, number>();
  for (const item of failed ?? []) {
    const reason = (BULK_FAILURE_REASONS as readonly string[]).includes(item.reason)
      ? (item.reason as BulkFailureReason)
      : "error";
    counts.set(reason, (counts.get(reason) ?? 0) + 1);
  }
  return BULK_FAILURE_REASONS.filter((reason) => counts.has(reason)).map((reason) => ({
    reason,
    count: counts.get(reason)!,
  }));
}
