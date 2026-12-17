import type { QueryClient } from "@tanstack/react-query";

/**
 * PERF-FE-06: the queries that show work orders (corrective requests, open PPMs, their pages,
 * counts and the dashboard). The server announces each change to the users who may see it;
 * these are reloaded through the normal API, which applies the visibility rule again.
 */
export const WORK_ORDER_QUERY_KEYS = [
  ["corrective-requests"],
  ["corrective-request"],
  ["open-ppms"],
  ["open-ppm"],
  ["open-ppms-stats"],
  ["work-orders"],
  ["work-order-spare-parts"],
  ["available-technicians"],
  ["reports-dashboard"],
] as const;

/**
 * Many changes can arrive at once (a PPM run makes one per asset), so they are gathered and
 * the queries are reloaded once per window. Only queries on screen refetch; the rest are
 * marked stale and reload when next opened.
 */
export function createWorkOrderRefresher(queryClient: QueryClient, windowMs = 1000) {
  let timer: ReturnType<typeof setTimeout> | undefined;

  const flush = () => {
    timer = undefined;
    for (const queryKey of WORK_ORDER_QUERY_KEYS) {
      void queryClient.invalidateQueries({ queryKey: [...queryKey] });
    }
  };

  return {
    schedule() {
      if (timer === undefined) {
        timer = setTimeout(flush, windowMs);
      }
    },
    cancel() {
      if (timer !== undefined) {
        clearTimeout(timer);
        timer = undefined;
      }
    },
  };
}
