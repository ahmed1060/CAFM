import { useMutation } from "@tanstack/react-query";
import notificationsApi from "../api/notifications.api";
import { useQueryClient } from "@tanstack/react-query";
import type { QueryKey } from "@tanstack/react-query";
import type { GeneralResponseType } from "@/core/types/types";
import type { AxiosError } from "axios";
import type { NotificationType } from "../types/notification.type";

type NotificationsPage = GeneralResponseType<{ data: NotificationType[] }>;
type InfinitePages = { pages: NotificationsPage[]; pageParams: unknown[] };

export function useMarkAllAsRead() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => notificationsApi.put("/mark", {}),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
      queryClient.invalidateQueries({ queryKey: ["notifications-show"] });
      queryClient.invalidateQueries({ queryKey: ["unread-notifications-count"] });
    },
  });
}

// this is for mark one notification as read ( the read at  is changing by backend from null to read at date )
export function useMarkAsRead() {
  const queryClient = useQueryClient();

  // Shows the notification as read at once, in every cached page of the list (their keys are
  // ["notifications", page, per_page, is_read]), and puts the pages back if the call fails
  // (P1-22, FE-11). The backend marks it read when the notification is opened (GET /{id}).
  return useMutation<
    GeneralResponseType<{ data: NotificationType[] }>,
    AxiosError,
    string,
    { previous: [QueryKey, NotificationsPage | InfinitePages | undefined][] }
  >({
    mutationFn: (id) => notificationsApi.get(`/${id}`),

    onMutate: async (id) => {
      await queryClient.cancelQueries({ queryKey: ["notifications"] });

      const previous = queryClient.getQueriesData<NotificationsPage | InfinitePages>({ queryKey: ["notifications"] });
      const readAt = new Date().toISOString();

      const markRead = (page: NotificationsPage): NotificationsPage => {
        if (!page?.data?.data) return page;
        return {
          ...page,
          data: {
            ...page.data,
            data: page.data.data.map((n) =>
              n.id == +id && n.read_at === null ? { ...n, read_at: readAt } : n,
            ),
          },
        };
      };

      // Both shapes are cached under "notifications": single pages, and the bell's pages
      // (useInfiniteNotifications, P1-40).
      queryClient.setQueriesData<NotificationsPage | InfinitePages>({ queryKey: ["notifications"] }, (old) => {
        if (!old) return old;
        if ("pages" in old) return { ...old, pages: old.pages.map(markRead) };
        return markRead(old);
      });

      return { previous };
    },

    onError: (_error, _id, context) => {
      context?.previous.forEach(([key, data]) => queryClient.setQueryData(key, data));
    },
    onSettled: () => {
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
      queryClient.invalidateQueries({ queryKey: ["notifications-show"] });
      queryClient.invalidateQueries({
        queryKey: ["unread-notifications-count"],
      });
    },
  });
}
