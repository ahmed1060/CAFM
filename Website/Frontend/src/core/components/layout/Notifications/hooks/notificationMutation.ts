import { useMutation } from "@tanstack/react-query";
import notificationsApi from "../api/notifications.api";
import { useQueryClient } from "@tanstack/react-query";
import type { GeneralResponseType } from "@/core/types/types";
import type { AxiosError } from "axios";
import type { NotificationType } from "../types/notification.type";

export function useMarkAllAsRead() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => notificationsApi.put("/mark", {}),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
      queryClient.invalidateQueries({ queryKey: ["notifications-show"] });
    },
  });
}

// this is for mark one notification as read ( the read at  is changing by backend from null to read at date )
export function useMarkAsRead() {
  const queryClient = useQueryClient();

  return useMutation<
    GeneralResponseType<{ data: NotificationType[] }>,
    AxiosError,
    string,
    NotificationType[]
  >({
    mutationFn: (id) => notificationsApi.get(`/${id}`),

    onMutate: async (id) => {
      await queryClient.cancelQueries({ queryKey: ["notifications"] });

      const previousNotifications = queryClient.getQueryData<
        NotificationType[]
      >(["notifications"]);

      queryClient.setQueryData(["notifications"], (old: any) => {
        if (!old) return old;
        return {
          ...old,
          data: {
            ...old.data,
            data: old.data.data.map((n: NotificationType) =>
              n.id == +id && n.read_at === null ? { ...n, read_at: null } : n,
            ),
          },
        };
      });

      return previousNotifications ?? [];
    },

    onError: (context) => {
      if (context) {
        queryClient.setQueryData(["notifications"], context);
      }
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
