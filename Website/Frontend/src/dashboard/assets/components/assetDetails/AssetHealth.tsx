import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { AssetHealthStatsType } from "../../types/assets.types";

interface AssetHealthProps {
  health?: Partial<AssetHealthStatsType>;
}

export default function AssetHealth({ health }: AssetHealthProps) {
  const { t } = useTranslation("assets");
  const totalMaintenanceEvents = health?.total_maintenance_events ?? 0;
  const avgResponseTime =
    health?.avg_response_time ??
    `${health?.avg_response_time_hours ?? 0}h`;
  const daysSinceLastIssue = health?.days_since_last_issue ?? "-";
  return (
    <BaseCard
      titleProps={{
        display: "flex",
        alignItems: "center",
        gap: "2",
      }}
      title={t("details.asset_health")}
    >
      <VStack alignItems="stretch" gap="4" pt="4">
        <VStack alignItems="stretch">
          <Text fontSize="sm">{t("details.total_maintenance_events")}</Text>
          <Text fontSize="xl" fontWeight="bold">
            {totalMaintenanceEvents}
          </Text>
        </VStack>
        <hr />
        <VStack alignItems="stretch">
          <Text fontSize="sm">{t("details.avg_response_time")}</Text>
          <Text fontSize="xl" fontWeight="bold">
            {avgResponseTime}
          </Text>
        </VStack>
        <hr />
        <VStack alignItems="stretch">
          <Text fontSize="sm">{t("details.days_since_issue")}</Text>
          <Text fontSize="xl" fontWeight="bold">
            {daysSinceLastIssue}
          </Text>
        </VStack>
      </VStack>
    </BaseCard>
  );
}
