import type { NotificationType } from "./types/notification.type";

/**
 * The screen a notification opens, from its reference kind (P1-35, contract C5).
 * Kinds without a screen (`other`, the old `work_order`) open nothing.
 */
export function notificationPath(
  notification: Pick<NotificationType, "reference_kind" | "reference_id">,
): string | null {
  const id = notification.reference_id;
  if (!id) return null;
  switch (notification.reference_kind) {
    case "corrective_work_order":
      return `/corrective-requests/${id}`;
    case "open_ppm_work_order":
      return `/open-ppms/${id}`;
    case "incident":
      return `/safety/incidents/${id}`;
    case "user":
      return `/users/${id}`;
    case "asset":
      return `/assets/${id}`;
    case "site":
      return `/sites/${id}`;
    default:
      return null;
  }
}
