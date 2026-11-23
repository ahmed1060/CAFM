import { Badge, HStack, Skeleton, VStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { SLAMetricsType } from "../../types/requests.types";
import { DetailRow } from "./DetailRow";

interface SLALayoutProps {
  title: string;
  metrics?: SLAMetricsType;
  isLoading: boolean;
  props?: React.ComponentProps<typeof VStack>;
}

export const SLALayout = ({
  title,
  metrics,
  isLoading,
  props,
}: SLALayoutProps) => {
  const { t } = useTranslation("requests");
  return (
    <VStack {...props} alignItems="stretch" gap={2}>
      <HStack justify="space-between">
        <Text fontWeight="semibold" fontSize="sm">
          {title}
        </Text>
        <Skeleton loading={isLoading}>
          <Badge colorPalette={metrics?.met ? "green" : "red"}>
            {metrics?.met
              ? t("corrective.details.sla.met")
              : t("corrective.details.sla.not_met")}
          </Badge>
        </Skeleton>
      </HStack>
      <VStack gap={1} alignItems="stretch">
        <DetailRow
          label={t("corrective.details.sla.expected")}
          value={
            metrics
              ? `${metrics.expected_minutes} ${t("corrective.details.sla.minutes_unit")}`
              : undefined
          }
          isLoading={isLoading}
        />
        <DetailRow
          label={t("corrective.details.sla.actual")}
          value={
            metrics
              ? `${metrics.actual_minutes} ${t("corrective.details.sla.minutes_unit")}`
              : undefined
          }
          isLoading={isLoading}
        />
        <DetailRow
          label={t("corrective.details.sla.variance")}
          value={
            metrics
              ? `${metrics.variance_minutes} ${t("corrective.details.sla.minutes_unit")}`
              : undefined
          }
          isLoading={isLoading}
        />
      </VStack>
    </VStack>
  );
};
