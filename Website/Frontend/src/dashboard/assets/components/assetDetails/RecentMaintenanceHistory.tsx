import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Badge,
  GridItem,
  HStack,
  Icon,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import {
  LuCalendar,
  LuClock,
  LuFileText,
  LuPackage,
  LuTimer,
  LuUser,
} from "react-icons/lu";
import type { RecentMaintenanceHistoryType } from "../../types/assets.types";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router-dom";
import { VirtualizedList } from "@/core/utils/VirtualizedList";
import { keyboardClick } from "@/core/utils/a11y";
import { formatDateTime } from "@/core/utils/dateTime";

export default function RecentMaintenanceHistory({
  history,
}: {
  history: RecentMaintenanceHistoryType[];
}) {
  const { t } = useTranslation("assets");
  const enumLabel = useEnumLabel();
  const navigate = useNavigate();

  const handleCardClick = (item: RecentMaintenanceHistoryType) => {
    if (item.work_order_type === 1) {
      navigate(`/open-ppms/${item.id}`);
      return;
    }

    navigate(`/corrective-requests/${item.id}`);
  };

  if (!history?.length) return null;
  return (
    <BaseCard
      titleProps={{
        display: "flex",
        alignItems: "center",
        gap: "2",
      }}
      title={
        <>
          <LuTimer /> {t("details.recent_maintenance_history")}
        </>
      }>
      <VStack alignItems="stretch" gap="4" pt="4">
        <VirtualizedList
          items={history}
          itemHeight={20}
          height={400}
          renderItem={(h) => (
            <VStack
              key={h.id}
              alignItems="stretch"
              gap="4"
              border="1px solid {colors.gray.200}"
              rounded="lg"
              p="4"
              cursor="pointer"
              transition="all 0.2s ease"
              _hover={{
                borderColor: "gray.300",
                bg: "gray.50",
              }}
              {...keyboardClick} onClick={() => handleCardClick(h)}>
              <VStack alignItems="stretch" gap="3">
                <HStack>
                  <Icon color="gray.500">
                    <LuCalendar />
                  </Icon>
                  <Text fontSize="sm" fontWeight="medium">
                    <bdi dir="ltr">{formatDateTime(h.created_at)}</bdi>
                  </Text>
                  <Badge colorPalette="green">{enumLabel("work_order_status", h.status, h.status_label)}</Badge>
                  <Badge colorPalette="blue">{h.work_order_type === 1 ? "PPM" : t("details.history_corrective")}</Badge>
                </HStack>
                <HStack>
                  <Icon color="gray.500">
                    <LuUser />
                  </Icon>
                  <Text fontSize="sm">
                    {t("details.history_technician_prefix")}{" "}
                    <Text as="strong" fontWeight="medium">
                      {h.technician_name || t("details.history_not_available")}
                    </Text>
                  </Text>
                </HStack>
                <HStack
                  bg="gray.50"
                  rounded="lg"
                  p="2"
                  border="1px solid {colors.gray.100}">
                  <Icon color="gray.500">
                    <LuFileText />
                  </Icon>
                  <Text as="span" color="gray.600" fontSize="sm">
                    {h.description || t("details.history_not_available")}
                  </Text>
                </HStack>
              </VStack>
              <VStack alignItems="stretch" gap="2">
                {h.spare_parts.length > 0 && (
                  <>
                    <HStack borderTop="1px solid {colors.gray.200}" pt="3">
                      <Icon color="blue.500">
                        <LuPackage />
                      </Icon>
                      <Text fontSize="sm" fontWeight="medium">
                        {t("details.history_spare_parts_title")}
                      </Text>
                    </HStack>
                    <VStack alignItems="stretch" gap="2">
                      {h.spare_parts.map((spare) => (
                        <SimpleGrid
                          columns={{ base: 2, md: 4 }}
                          key={spare.id}
                          alignItems="stretch"
                          gap="2"
                          bg="blue.50"
                          border="1px solid {colors.blue.100}"
                          rounded="lg"
                          p="2">
                          <GridItem>
                            <VStack alignItems="stretch" gap="2">
                              <Text fontSize="xs" color="gray.500">
                                {t("details.history_part_name")}
                              </Text>
                              <Text fontSize="sm" fontWeight="medium">
                                {spare.part_name}
                              </Text>
                            </VStack>
                          </GridItem>
                          <GridItem>
                            <VStack alignItems="stretch" gap="2">
                              <Text fontSize="xs" color="gray.500">
                                {t("details.history_quantity")}
                              </Text>
                              <Text fontSize="sm" fontWeight="medium">
                                {spare.quantity}
                              </Text>
                            </VStack>
                          </GridItem>
                          <GridItem>
                            <VStack alignItems="stretch" gap="2">
                              <Text fontSize="xs" color="gray.500">
                                {t("details.history_po_number")}
                              </Text>
                              <Text fontSize="sm" color="blue.600">
                                {spare.po_number}
                              </Text>
                            </VStack>
                          </GridItem>
                          <GridItem>
                            <VStack alignItems="stretch" gap="2">
                              <Text fontSize="xs" color="gray.500">
                                {t("details.history_date_added")}
                              </Text>
                              <HStack>
                                <Icon color="gray.500" size="xs">
                                  <LuClock />
                                </Icon>
                                <Text fontSize="xs" color="gray.500">
                                  <bdi dir="ltr">{formatDateTime(spare.date_added)}</bdi>
                                </Text>
                              </HStack>
                            </VStack>
                          </GridItem>
                        </SimpleGrid>
                      ))}
                    </VStack>
                  </>
                )}
              </VStack>
            </VStack>
          )}
        />
      </VStack>
    </BaseCard>
  );
}
