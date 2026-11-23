import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Heading, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { HistoryItem } from "./HistoryItem";
import type { CorrectiveRequestType } from "../../types/requests.types";

interface StatusHistorySectionProps {
  request?: CorrectiveRequestType;
}

export const StatusHistorySection = ({
  request,
}: StatusHistorySectionProps) => {
  const { t } = useTranslation("requests");

  if (!request?.status_history || request.status_history.length === 0)
    return null;

  return (
    <BaseCard>
      <VStack alignItems="stretch" gap="6">
        <Heading size="md">{t("corrective.details.status_history")}</Heading>
        <VStack alignItems="stretch" gap="4">
          {request.status_history.map((history, index) => (
            <HistoryItem
              key={history.id}
              history={history}
              isLast={index === request.status_history.length - 1}
            />
          ))}
        </VStack>
      </VStack>
    </BaseCard>
  );
};
