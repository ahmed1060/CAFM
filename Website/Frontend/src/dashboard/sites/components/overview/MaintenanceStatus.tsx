import BaseCard from "@/core/components/ui/cards/BaseCard";
import { HStack, Text, VStack } from "@chakra-ui/react";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

export default function MaintenanceStatus({ site }: { site?: SiteType }) {
  const { t } = useTranslation("sites");
  return (
    <BaseCard title={t("overview.maintenance_status")}>
      <VStack alignItems="stretch" pt="4">
        <HStack justifyContent="space-between" p="4" bg="orange.50">
          <Text fontWeight="medium" fontSize="sm">
            {t("overview.total_open_requests")}
          </Text>
          <Text fontWeight="bold" color="orange.500">
            {site?.open_requests_count || 0}
          </Text>
        </HStack>
        <HStack justifyContent="space-between" p="4" bg="red.50">
          <Text fontWeight="medium" fontSize="sm">
            {t("overview.overdue_ppm")}
          </Text>
          <Text fontWeight="bold" color="red.500">
            {site?.overdue_ppm_count || 0}
          </Text>
        </HStack>
      </VStack>
    </BaseCard>
  );
}
