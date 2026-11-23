import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Heading, SimpleGrid, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { SLALayout } from "./SLALayout";
import type { CorrectiveRequestType } from "../../types/requests.types";

interface SLAPerformanceSectionProps {
  request?: CorrectiveRequestType;
  isLoading: boolean;
}

export const SLAPerformanceSection = ({
  request,
  isLoading,
}: SLAPerformanceSectionProps) => {
  const { t } = useTranslation("requests");
  return (
    <BaseCard>
      <VStack alignItems="stretch" gap={6}>
        <Heading size="md">{t("corrective.details.sla.title")}</Heading>
        <SimpleGrid columns={{ base: 1, md: 2 }} gap={4}>
          <SLALayout
            props={{
              bg: request?.sla_performance?.response_time?.met
                ? "green.50"
                : "red.50",
              border: "2px solid",
              borderColor: request?.sla_performance?.response_time?.met
                ? "green.200"
                : "red.200",
              p: 4,
              rounded: "lg",
              flexDirection: "column",
              alignItems: "start",
            }}
            title={t("corrective.details.sla.response")}
            metrics={request?.sla_performance?.response_time}
            isLoading={isLoading}
          />
          <SLALayout
            props={{
              bg: request?.sla_performance?.resolution_time?.met
                ? "green.50"
                : "red.50",
              border: "2px solid",
              borderColor: request?.sla_performance?.resolution_time?.met
                ? "green.200"
                : "red.200",
              p: 4,
              rounded: "lg",
              flexDirection: "column",
              alignItems: "start",
            }}
            title={t("corrective.details.sla.resolution")}
            metrics={request?.sla_performance?.resolution_time}
            isLoading={isLoading}
          />
        </SimpleGrid>
      </VStack>
    </BaseCard>
  );
};
