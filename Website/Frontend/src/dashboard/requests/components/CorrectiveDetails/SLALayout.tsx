import { Badge, HStack, Skeleton, VStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { SLAMetricsType } from "../../types/requests.types";
import { slaMinutes, slaState, slaStateColor } from "../../utils/slaState";
import { DetailRow } from "./DetailRow";

interface SLALayoutProps {
  title: string;
  metrics?: SLAMetricsType;
  isLoading: boolean;
  props?: React.ComponentProps<typeof VStack>;
}

const stateLabel = {
  no_sla: "corrective.details.sla.no_sla",
  pending: "corrective.details.sla.pending",
  met: "corrective.details.sla.met",
  missed: "corrective.details.sla.not_met",
} as const;

export const SLALayout = ({
  title,
  metrics,
  isLoading,
  props,
}: SLALayoutProps) => {
  const { t } = useTranslation("requests");
  const state = slaState(metrics);
  const unit = t("corrective.details.sla.minutes_unit");
  return (
    <VStack {...props} alignItems="stretch" gap={2}>
      <HStack justify="space-between">
        <Text fontWeight="semibold" fontSize="sm">
          {title}
        </Text>
        <Skeleton loading={isLoading}>
          <Badge colorPalette={slaStateColor[state]}>{t(stateLabel[state])}</Badge>
        </Skeleton>
      </HStack>
      <VStack gap={1} alignItems="stretch">
        <DetailRow
          label={t("corrective.details.sla.expected")}
          value={
            state === "no_sla"
              ? t("corrective.details.sla.no_target")
              : slaMinutes(metrics?.expected_minutes, unit)
          }
          isLoading={isLoading}
        />
        <DetailRow
          label={t("corrective.details.sla.actual")}
          value={metrics ? slaMinutes(metrics.actual_minutes, unit) : undefined}
          isLoading={isLoading}
        />
        <DetailRow
          label={t("corrective.details.sla.variance")}
          value={metrics ? slaMinutes(metrics.variance_minutes, unit) : undefined}
          isLoading={isLoading}
        />
      </VStack>
    </VStack>
  );
};
