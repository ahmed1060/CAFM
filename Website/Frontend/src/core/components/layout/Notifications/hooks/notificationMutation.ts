import { useMutation } from "@tanstack/react-query";
import notificationsApi from "../api/notifications.api";
import { useQueryClient } from "@tanstack/react-query";
import type { QueryKey } from "@tanstack/react-query";
import type { GeneralResponseType } from "@/core/types/types";
import type { AxiosError } from "axios";
import type { NotificationType } from "../types/notification.type";

type NotificationsPage = GeneralResponseType<{ data: NotificationType[] }>;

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
    { previous: [QueryKey, NotificationsPage | undefined][] }
  >({
    mutationFn: (id) => notificationsApi.get(`/${id}`),

    onMutate: async (id) => {
      await queryClient.cancelQueries({ queryKey: ["notifications"] });

      const previous = queryClient.getQueriesData<NotificationsPage>({ queryKey: ["notifications"] });
      const readAt = new Date().toISOString();

      queryClient.setQueriesData<NotificationsPage>({ queryKey: ["notifications"] }, (old) => {
        if (!old?.data?.data) return old;
        return {
          ...old,
          data: {
            ...old.data,
            data: old.data.data.map((n) =>
              n.id == +id && n.read_at === null ? { ...n, read_at: readAt } : n,
            ),
          },
        };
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
