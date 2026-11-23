import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Heading, SimpleGrid, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { DetailRow } from "./DetailRow";
import type { CorrectiveRequestType } from "../../types/requests.types";

interface TimeTrackingSectionProps {
  request?: CorrectiveRequestType;
  isLoading: boolean;
}

export const TimeTrackingSection = ({
  request,
  isLoading,
}: TimeTrackingSectionProps) => {
  const { t } = useTranslation("requests");

  return (
    <BaseCard>
      <VStack alignItems="stretch" gap={6}>
        <Heading size="md">
          {t("corrective.details.time_tracking.title")}
        </Heading>
        <SimpleGrid columns={{ base: 1, md: 3 }} gap={10}>
          <DetailRow
            props={{
              bg: "gray.100",
              p: 4,
              rounded: "lg",
              flexDirection: "column",
              alignItems: "start",
            }}
            fontSize="2xl"
            color="black"
            label={t("corrective.details.time_tracking.total_duration")}
            value={
              request?.time_tracking
                ? `${request.time_tracking.total_minutes} ${t("corrective.details.sla.minutes_unit")}`
                : "—"
            }
            isLoading={isLoading}
          />
          <DetailRow
            props={{
              bg: "green.100",
              p: 4,
              rounded: "lg",
              flexDirection: "column",
              alignItems: "start",
            }}
            fontSize="2xl"
            color="green.700"
            label={t("corrective.details.time_tracking.active_sla")}
            value={
              request?.time_tracking
                ? `${request.time_tracking.active_sla_minutes} ${t("corrective.details.sla.minutes_unit")}`
                : "—"
            }
            isLoading={isLoading}
          />
          <DetailRow
            props={{
              bg: "orange.100",
              p: 4,
              rounded: "lg",
              flexDirection: "column",
              alignItems: "start",
            }}
            fontSize="2xl"
            color="orange.700"
            label={t("corrective.details.time_tracking.frozen")}
            value={
              request?.time_tracking
                ? `${request.time_tracking.frozen_minutes} ${t("corrective.details.sla.minutes_unit")}`
                : "—"
            }
            isLoading={isLoading}
          />
        </SimpleGrid>
      </VStack>
    </BaseCard>
  );
};
