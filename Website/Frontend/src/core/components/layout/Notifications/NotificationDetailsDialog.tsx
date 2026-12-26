import { formatDateTime } from "@/core/utils/dateTime";
import { useTranslation } from "react-i18next";
import type { NotificationType } from "./types/notification.type";
import BaseDialog from "../../ui/dialogs/BaseDialog";
import { Box, Button, HStack, Icon, Separator, Text, VStack } from "@chakra-ui/react";
import {
  LuBell,
  LuCalendar,
  LuCircleCheck,
  LuClock,
  LuInfo,
  LuMailOpen,
  LuTriangleAlert,
  LuExternalLink,
} from "react-icons/lu";
import { useNavigate } from "react-router";
import { notificationPath } from "./notificationLink";
import moment from "moment";
import BaseLoader from "../../ui/loaders/BaseLoader";

interface NotificationDetailsDialogProps {
  notification: NotificationType | null;
  open: boolean;
  onClose: () => void;
  isMarkAsReadPending: boolean;
}

const statusConfig = {
  1: { icon: LuCircleCheck, color: "green.600", bg: "green.50" },
  2: { icon: LuTriangleAlert, color: "orange.600", bg: "orange.50" },
  default: { icon: LuInfo, color: "blue.600", bg: "blue.50" },
};

export const NotificationDetailsDialog = ({
  notification,
  open,
  onClose,
  isMarkAsReadPending,
}: NotificationDetailsDialogProps) => {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const link = notification ? notificationPath(notification) : null;
  const currentLanguage = i18n.language as keyof NotificationType["title"];

  if (!notification) return null;

  const status =
    statusConfig[notification.status as keyof typeof statusConfig] ??
    statusConfig.default;

  return (
    <BaseDialog
      open={open}
      title={t("notifications.details_title", "Notification Details")}
      onOpenChange={({ open }) => !open && onClose()}
    >
      {isMarkAsReadPending ? (
        <BaseLoader />
      ) : (
        <VStack align="stretch" gap={4} py={2}>
          {/* Status icon + title */}
          <HStack gap={3} align="center" >
            <Box
              p={2.5}
              borderRadius="xl"
              bg={status.bg}
              // display="flex"
              // alignItems="center"
              // justifyContent="center"
              flexShrink={0}
            >
              <Icon as={status.icon} boxSize={5} color={status.color} />
            </Box>
            <VStack align="start" gap={0.5} flex={1}>
              <Text
                fontWeight="bold"
                fontSize="md"
                color="gray.800"
                lineHeight="short"
              >
                {notification.title[currentLanguage] || "- - -"}
              </Text>
              {notification.read_at === null && (
                <HStack gap={1.5}>
                  <Box boxSize={2} borderRadius="full" bg="blue.500" />
                  <Text fontSize="xs" color="blue.600" fontWeight="medium">
                    {t("notifications.unread", "Unread")}
                  </Text>
                </HStack>
              )}
            </VStack>
          </HStack>

          <Separator />

          {/* Full content */}
          <VStack align="start" gap={1.5}>
            <HStack gap={1.5}>
              <Icon as={LuBell} boxSize={3.5} color="gray.500" />
              <Text
                fontSize="xs"
                fontWeight="semibold"
                color="gray.500"
                textTransform="uppercase"
                letterSpacing="wider"
              >
                {t("notifications.message", "Message")}
              </Text>
            </HStack>
            <Text fontSize="sm" color="gray.700" lineHeight="tall">
              {notification.content[currentLanguage] || "- - -"}
            </Text>
          </VStack>

          <Separator />

          {/* Meta info */}
          <VStack align="stretch" gap={2}>
            <HStack justify="space-between">
              <HStack gap={1.5} color="gray.500">
                <Icon as={LuCalendar} boxSize={3.5} />
                <Text fontSize="xs" fontWeight="medium">
                  {t("notifications.created_at", "Received")}
                </Text>
              </HStack>
              <Text fontSize="xs" color="gray.600">
                {moment(notification.created_at).format("YYYY-MM-DD")}
              </Text>
            </HStack>

            <HStack justify="space-between">
              <HStack gap={1.5} color="gray.500">
                <Icon as={LuClock} boxSize={3.5} />
                <Text fontSize="xs" fontWeight="medium">
                  {t("notifications.time", "Time")}
                </Text>
              </HStack>
              <Text fontSize="xs" color="gray.600">
                {formatDateTime(notification.created_at, "HH:mm")}
              </Text>
            </HStack>

            {notification.read_at && (
              <HStack justify="space-between">
                <HStack gap={1.5} color="gray.500">
                  <Icon as={LuMailOpen} boxSize={3.5} />
                  <Text fontSize="xs" fontWeight="medium">
                    {t("notifications.read_at", "Read at")}
                  </Text>
                </HStack>
                <Text fontSize="xs" color="gray.600">
                  <bdi dir="ltr">{formatDateTime(notification.read_at)}</bdi>
                </Text>
              </HStack>
            )}
          </VStack>

          {/* Open what the notification is about (P1-35, contract C5) */}
          {link && (
            <HStack justify="flex-end">
              <Button
                size="sm"
                variant="outline"
                onClick={() => {
                  onClose();
                  navigate(link);
                }}>
                <Icon as={LuExternalLink} />
                {t("notifications.open", "Open")}
              </Button>
            </HStack>
          )}
        </VStack>
      )}
    </BaseDialog>
  );
};
