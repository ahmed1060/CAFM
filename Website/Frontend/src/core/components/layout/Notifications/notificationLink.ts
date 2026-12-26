import type { NotificationType } from "./types/notification.type";

/** The English title of the server's "New PPM work orders" notice (P1-32, PpmGenerationDigest). */
export const NEW_PPM_WORK_ORDERS_TITLE = "New PPM work orders";

/** The English title of the server's reorder notice (warehouse part 3, AlertReorder). */
export const REORDER_TITLE = "Spare parts to reorder";

/** Open PPM status "Pending Assignment": the orders that notice asks someone to assign. */
const PENDING_ASSIGNMENT = 1;

/**
 * The screen a notification opens, from its reference kind (P1-35, contract C5).
 * Kinds without a screen (`other`, the old `work_order`) open nothing.
 * The "New PPM work orders" notice is about a site, and opens that site's
 * open PPM orders waiting to be assigned (P1-32). The reorder notice opens the
 * site's reorder list in the warehouse.
 */
export function notificationPath(
  notification: Pick<NotificationType, "reference_kind" | "reference_id"> & {
    title?: Partial<NotificationType["title"]> | null;
  },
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
      if (notification.title?.en === NEW_PPM_WORK_ORDERS_TITLE) {
        return `/open-ppms?site_id=${id}&status=${PENDING_ASSIGNMENT}`;
      }
      if (notification.title?.en === REORDER_TITLE) {
        return `/warehouse?site_id=${id}&tab=reorder`;
      }
      return `/sites/${id}`;
    default:
      return null;
  }
}
