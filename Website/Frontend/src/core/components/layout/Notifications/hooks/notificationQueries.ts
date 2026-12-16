import { useInfiniteQuery, useQuery } from "@tanstack/react-query";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import notificationsApi from "../api/notifications.api";
import type { NotificationType } from "../types/notification.type";

// get unread notifications count
export function useGetUnreadNotificationsCount() {
  return useQuery<
    GeneralResponseType<{ unread_notifications_count: number }>,
    Error,
    { unread_notifications_count: number }
  >({
    queryKey: ["unread-notifications-count"],
    queryFn: () => notificationsApi.get("/unread-count"),
    select: (res) => res.data,
    placeholderData: (prev) => prev,
  });
}

// get all notifications
export function useGetNotifications(page: number, per_page: number, is_read?: string | number) {
  return useQuery<
    GeneralResponseType<{ data: NotificationType[] }>,
    Error,
    { data: NotificationType[] }
  >({
    queryKey: ["notifications", page, per_page, is_read],
    queryFn: () => notificationsApi.get(`?page=${page}&per_page=${per_page}${is_read ? `&is_read=${is_read}` : ""}`),
    select: (res) => res.data,
    placeholderData: (prev) => prev,
  });
}

// The bell's list, page by page: scrolling down asks for the next page only, instead of
// asking again for everything with a bigger per_page (PERF-FE-06, P1-40).
export type NotificationsListPage = GeneralResponseType<{ data: NotificationType[]; meta?: MetaType }>;

export function useInfiniteNotifications(perPage: number, is_read?: string | number) {
  return useInfiniteQuery({
    queryKey: ["notifications", "infinite", perPage, is_read],
    queryFn: ({ pageParam }) =>
      notificationsApi.get<NotificationsListPage>(
        `?page=${pageParam}&per_page=${perPage}${is_read ? `&is_read=${is_read}` : ""}`,
      ),
    initialPageParam: 1,
    getNextPageParam: (last) => {
      const meta = last.data?.meta;
      return meta && meta.current_page < meta.last_page ? meta.current_page + 1 : undefined;
    },
  });
}
