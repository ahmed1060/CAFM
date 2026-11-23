import { useQuery } from "@tanstack/react-query";
import type { GeneralResponseType } from "@/core/types/types";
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
