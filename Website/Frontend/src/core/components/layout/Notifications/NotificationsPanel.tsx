import { useEffect, useRef, useState } from "react";
import { useTranslation } from "react-i18next";
import { useMarkAllAsRead, useMarkAsRead } from "./hooks/notificationMutation";
import {
  useInfiniteNotifications,
  useGetUnreadNotificationsCount,
} from "./hooks/notificationQueries";
import type { NotificationType } from "./types/notification.type";
import { NotificationDetailsDialog } from "./NotificationDetailsDialog";

import {
  Badge,
  Box,
  Button,
  HStack,
  Icon,
  Popover,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuBell, LuInfo, LuCircleCheck, LuTriangleAlert } from "react-icons/lu";
import BaseLoader from "../../ui/loaders/BaseLoader";
import moment from "moment";
import { keyboardClick } from "@/core/utils/a11y";

export const NotificationsPanel = () => {
  const { t, i18n } = useTranslation();
  const contentRef = useRef<HTMLDivElement>(null);
  const currentLanguage = i18n.language as keyof NotificationType["title"];

  const [isReadFilter, setIsReadFilter] = useState<number | undefined>(
    undefined,
  );

  const {
    data: notificationPages,
    isLoading: isNotificationListLoading,
    hasNextPage,
    isFetchingNextPage,
    fetchNextPage,
  } = useInfiniteNotifications(10, isReadFilter);

  // Near the bottom: ask for the next page only (PERF-FE-06).
  const handleScroll = (e: React.UIEvent<HTMLDivElement>) => {
    const target = e.currentTarget;
    if (
      target.scrollHeight - target.scrollTop <= target.clientHeight + 1 &&
      hasNextPage &&
      !isFetchingNextPage
    ) {
      fetchNextPage();
    }
  };

  const notificationList = notificationPages?.pages.flatMap((page) => page.data?.data ?? []);

  const { mutate: markAllAsRead, isPending } = useMarkAllAsRead();

  const handleMarkAll = () => {
    markAllAsRead();
  };

  const { data: unreadNotificationsCountData } =
    useGetUnreadNotificationsCount();
  const unreadCount =
    unreadNotificationsCountData?.unread_notifications_count ?? 0;

  const [selectedNotification, setSelectedNotification] =
    useState<NotificationType | null>(null);

  const { mutate: markAsRead, isPending: isMarkAsReadPending } =
    useMarkAsRead();

  const handleShowNotification = (notification: NotificationType) => {
    markAsRead(String(notification.id));
    setSelectedNotification(notification);
  };


  useEffect(() => {
    if (contentRef.current) {
      contentRef.current.style.pointerEvents = "auto";
    }
  }, [selectedNotification]);
  return (
    <>
      <Popover.Root positioning={{ placement: "bottom-end" }}>
        <Popover.Trigger asChild>
          <Box position="relative">
            <Button
              variant="ghost"
              rounded="full"
              p={0}
              minW="10"
              h="10"
              aria-label={
                unreadCount > 0
                  ? `${t("notifications.title")} (${unreadCount})`
                  : t("notifications.title")
              }>
              <Icon as={LuBell} boxSize={5} />
              {/* unread notifications count */}
              {unreadCount > 0 && (
                <Badge
                  bg="red.500"
                  color="white"
                  borderRadius="full"
                  position="absolute"
                  top="1"
                  insetEnd="1"
                  size="sm"
                  px={1}
                  minW="4"
                  h="4"
                  display="flex"
                  alignItems="center"
                  justifyContent="center"
                  fontSize="10px"
                  border="2px solid"
                  borderColor="white"
                  className="animate-pulse-soft">
                  {unreadCount}
                </Badge>
              )}
            </Button>
          </Box>
        </Popover.Trigger>
        <Popover.Content
          width={{ base: "calc(100% - 2rem)", lg: "400px" }}
          p={0}
          overflow="hidden"
          boxShadow="0 8px 32px 0 rgba(7, 8, 20, 0.15)"
          borderRadius="2xl"
          bg="rgba(255, 255, 255, 1)"
          borderColor="whiteAlpha.600"
          borderWidth="1px"
          className="animate-fly-in"
          pos="absolute"
          top="60px"
          ref={contentRef}>
          <Popover.Arrow />
          <Popover.Header
            px={4}
            py={4}
            borderBottomWidth="1px"
            borderColor="whiteAlpha.400"
            bg="transparent">
            <HStack justify="space-between" width="full">
              <Text fontWeight="bold" fontSize="lg" color="gray.800">
                {t("notifications.title")}
              </Text>
              {/* mark all as read button */}
              {unreadCount > 0 && (
                <Button
                  size="xs"
                  variant="ghost"
                  color="blue.600"
                  _hover={{ bg: "whiteAlpha.300" }}
                  onClick={handleMarkAll}
                  disabled={isPending}
                  fontSize="xs"
                  bg="blue.50">
                  {t("notifications.mark_all_as_read")}
                </Button>
              )}
            </HStack>
          </Popover.Header>
          <Popover.Body p={0}>
            {/* notifications list */}
            <VStack
              gap={0}
              align="stretch"
              maxH="350px"
              overflowY="auto"
              onScroll={handleScroll}>
              {(notificationList?.length ?? 0) > 0 ? (
                isNotificationListLoading ? (
                  <BaseLoader />
                ) : (
                  notificationList?.map((notification: NotificationType) => (
                    <Box
                      key={notification.id}
                      p={4}
                      borderBottomWidth="1px"
                      borderColor="whiteAlpha.300"
                      _last={{ borderBottomWidth: 0 }}
                      bg={
                        notification.read_at !== null
                          ? "transparent"
                          : "rgba(20, 71, 230, 0.03)"
                      }
                      cursor="pointer"
                      _hover={{
                        bg: "whiteAlpha.500",
                        transform: "translateY(-1px)",
                        boxShadow: "sm",
                      }}
                      transition="all 0.2s cubic-bezier(0.4, 0, 0.2, 1)"
                      {...keyboardClick} onClick={() => handleShowNotification(notification)}>
                      {/* handle notification icons  */}
                      <HStack align="start" gap={3}>
                        <Icon
                          as={
                            notification.status === 1
                              ? LuCircleCheck
                              : notification.status === 2
                                ? LuTriangleAlert
                                : LuInfo
                          }
                          boxSize={4.5}
                          color={
                            notification.status === 1
                              ? "green.600"
                              : notification.status === 2
                                ? "orange.600"
                                : "blue.600"
                          }
                          mt={1}
                        />
                        <VStack align="start" gap={0} flex={1}>
                          <Text
                            fontWeight={
                              notification.read_at !== null ? "medium" : "bold"
                            }
                            fontSize="sm"
                            color="gray.800">
                            {notification.title[currentLanguage] || "- - -"}
                          </Text>
                          <Text fontSize="xs" color="gray.600" lineClamp={2}>
                            {notification.content[currentLanguage] || "- - -"}
                          </Text>
                          <Text
                            fontWeight="medium"
                            fontSize="10px"
                            color="gray.500"
                            mt={1}>
                            {moment(notification.created_at).format(
                              "YYYY-MM-DD h:mm:ss a",
                            ) || "- - -"}
                          </Text>
                        </VStack>
                        {notification.read_at === null && (
                          <Box
                            boxSize={2.5}
                            borderRadius="full"
                            bg="blue.600"
                            mt={2}
                            boxShadow="0 0 8px rgba(37, 99, 235, 0.5)"
                          />
                        )}
                      </HStack>
                    </Box>
                  ))
                )
              ) : (
                <Box p={8} textAlign="center">
                  <Text color="gray.500">
                    {t("notifications.no_notifications")}
                  </Text>
                </Box>
              )}
            </VStack>
          </Popover.Body>

          {(isNotificationListLoading || isFetchingNextPage) && <BaseLoader size="md" />}

          <Popover.Footer
            px={4}
            py={3}
            borderTopWidth="1px"
            borderColor="whiteAlpha.400"
            bg="rgba(0, 0, 0, 0.02)"
            alignItems="center"
            justifyContent="center">
            <HStack w="full" gap={2} justifyContent="space-between">
              <Button
                flex={1}
                size="sm"
                colorPalette="blue"
                variant={isReadFilter === undefined ? "solid" : "outline"}
                onClick={() => setIsReadFilter(undefined)}>
                {t("notifications.filter_all")}
              </Button>
              <Button
                flex={1}
                size="sm"
                colorPalette="blue"
                variant={isReadFilter === 1 ? "solid" : "outline"}
                onClick={() => setIsReadFilter(1)}>
                {t("notifications.filter_read")}
              </Button>
              <Button
                flex={1}
                size="sm"
                colorPalette="blue"
                variant={isReadFilter === 2 ? "solid" : "outline"}
                onClick={() => setIsReadFilter(2)}>
                {t("notifications.filter_unread")}
              </Button>
            </HStack>
          </Popover.Footer>
        </Popover.Content>
      </Popover.Root>

      <NotificationDetailsDialog
        notification={selectedNotification}
        isMarkAsReadPending={isMarkAsReadPending}
        open={selectedNotification !== null}
        onClose={() => setSelectedNotification(null)}
      />
    </>
  );
};
