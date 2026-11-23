import TopBar from "@/core/components/layout/pages/Topbar";
import { Badge, HStack, Skeleton } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { CorrectiveRequestType } from "../../types/requests.types";
import {
  getPriorityColor,
  getStatusColor,     
  priorityOptions,
} from "../../utils/requests.constants";

interface CorrectiveDetailsHeaderProps {
  request?: CorrectiveRequestType;
  isLoading: boolean;
}

export const CorrectiveDetailsHeader = ({
  request,
  isLoading,
}: CorrectiveDetailsHeaderProps) => {
  const { t } = useTranslation("requests");
  const priorityData = priorityOptions.find((p) => p.id === request?.priority);

  if (isLoading) {
    return <Skeleton loading={isLoading} h="80px" />;
  }

  return (
    <TopBar
      title={`${t("corrective.table.id")}: ${request?.wo_number || request?.id}`}
      // description={request?.description}
      props={{ flexDir: { base: "column", md: "row" } }}
    >
      <HStack>
        <Badge
          colorPalette={
            request?.priority ? getPriorityColor[request.priority] : "gray"
          }
        >
          {priorityData
            ? t(
                `corrective.create.priorities.${priorityData.title.toLowerCase()}`,
              )
            : "—"}
        </Badge>
        <Badge
          colorPalette={
            request?.status ? getStatusColor[request.status] : "gray"
          }
        >
          {request?.status ? t(`corrective.statuses.${request.status}`) : "—"}
        </Badge>
      </HStack>
    </TopBar>
  );
};
