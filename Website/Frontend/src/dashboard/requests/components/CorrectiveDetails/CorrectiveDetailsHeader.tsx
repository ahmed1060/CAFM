import TopBar from "@/core/components/layout/pages/Topbar";
import { Badge, HStack, Skeleton } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { CorrectiveRequestType } from "../../types/requests.types";
import {
  getPriorityColor,
  getStatusColor,
} from "../../utils/requests.constants";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";

interface CorrectiveDetailsHeaderProps {
  request?: CorrectiveRequestType;
  isLoading: boolean;
}

export const CorrectiveDetailsHeader = ({
  request,
  isLoading,
}: CorrectiveDetailsHeaderProps) => {
  const { t } = useTranslation("requests");
  const enumLabel = useEnumLabel();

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
            request?.priority ? (getPriorityColor[request.priority] ?? "gray") : "gray"
          }
        >
          {enumLabel("work_order_priority", request?.priority, "—")}
        </Badge>
        <Badge
          colorPalette={
            request?.status ? (getStatusColor[request.status] ?? "gray") : "gray"
          }
        >
          {request?.status ? t(`corrective.statuses.${request.status}`, { defaultValue: enumLabel("work_order_status", request.status) }) : "—"}
        </Badge>
      </HStack>
    </TopBar>
  );
};
