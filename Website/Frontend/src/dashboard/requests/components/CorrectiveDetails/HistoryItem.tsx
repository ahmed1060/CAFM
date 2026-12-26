import { formatDateTime } from "@/core/utils/dateTime";
import { Badge, Box, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { StatusHistoryType } from "../../types/requests.types";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";

/** The one comment the server writes itself. */
const CREATED = "Work order created";

interface HistoryItemProps {
  history: StatusHistoryType;
  isLast: boolean;
}

export const HistoryItem = ({ history, isLast }: HistoryItemProps) => {
  const { t } = useTranslation("requests");
  const enumLabel = useEnumLabel();

  const getStatusColor = (status: string | number) => {
    switch (String(status)) {
      case "1":
        return "pink";
      case "2":
        return "orange";
      case "3":
        return "blue";
      case "4":
        return "green";
      case "5":
        return "yellow";
      case "6":
        return "red";
      case "7":
        return "yellow";
      case "8":
        return "purple";
      default:
        return "gray";
    }
  };

  return (
    <HStack alignItems="flex-start" gap="4">
      <VStack gap="0" alignItems="center" alignSelf="stretch">
        <Box
          border="2px solid"
          borderColor="brand.500"
          rounded="full"
          p="0.5"
          mt="1">
          <Box bg="brand.500" rounded="full" boxSize="2" />
        </Box>
        {!isLast && <Box w="1px" flex="1" bg="gray.200" my="1" />}
      </VStack>
      <VStack
        alignItems="stretch"
        gap="1"
        flex="1"
        pb={isLast ? 0 : 4}
        overflow="hidden">
        <HStack justify="space-between">
          <Badge size="sm" colorPalette={getStatusColor(history.status)}>
            {t(`corrective.statuses.${history.status}`, { defaultValue: enumLabel("work_order_status", history.status) })}
          </Badge>
          <Text fontSize="xs" color="gray.500" dir="ltr">
            {formatDateTime(history.created_at)}
          </Text>
        </HStack>
        <Text fontSize="sm" fontWeight="semibold">
          {history.changedByUser?.full_name}
        </Text>
        {history.comments && (
          <Text fontSize="sm" color="gray.600">
            {t("corrective.details.reason_label")}{" "}
            <Text as="span" fontStyle="italic">
              {history.comments === CREATED ? t("corrective.details.created_note") : history.comments}
            </Text>
          </Text>
        )}
      </VStack>
    </HStack>
  );
};
