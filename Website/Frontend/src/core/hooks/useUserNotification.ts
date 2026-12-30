import { useEffect } from "react";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { getEcho } from "../websocket/echoClient";
import { toaster } from "../components/ui/toaster";
import { useTranslation } from "react-i18next";
import { useQueryClient } from "@tanstack/react-query";
import { createWorkOrderRefresher } from "./workOrderLiveUpdates";

export const useUserNotification = () => {
  const { user, isAuthenticated } = useAuth();
  const { i18n } = useTranslation();
  const queryClient = useQueryClient();
  useEffect(() => {
    if (!isAuthenticated || !user) return;

    const channelName = `App.Models.User.${user?.data?.id}`;
    const echo = getEcho();
    const channel = echo.private(channelName);

    channel.listen(".UserNotificationCreated", (payload: any) => {
      toaster.create({
        title:
          payload?.notification?.title_i18n?.[i18n.language] ||
          payload?.notification?.title,
        description:
          payload?.notification?.content_i18n?.[i18n.language] ||
          payload?.notification?.content,
        type: "info",
      });
      queryClient.invalidateQueries({
        queryKey: ["notifications"],
      });
      // The number on the bell is a query of its own.
      queryClient.invalidateQueries({
        queryKey: ["unread-notifications-count"],
      });
    });

    // PERF-FE-06: a work order this user can see was created, changed or deleted.
    const workOrders = createWorkOrderRefresher(queryClient);
    channel.listen(".WorkOrderChanged", () => workOrders.schedule());

    return () => {
      channel.stopListening(".UserNotificationCreated");
      channel.stopListening(".WorkOrderChanged");
      workOrders.cancel();
      echo.leave(channelName);
    };
  }, [user, isAuthenticated, i18n]);
};
