import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetUser } from "../hooks/usersQueries";
import { useParams } from "react-router";
import { formatNumber } from "@/core/utils/main.constants";

export default function UserTicketsOverView() {
  const { t } = useTranslation("users");
  const { id } = useParams<{ id: string }>();

  const { data: userData , isLoading } = useGetUser(Number(id));

  const ticketsOverView = userData?.data?.performance;
  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 4,
      }}
      gap={4}
      w="full"
      pt="4"
    >
      <GridItem>
        <BasicCard
          title={t("view_user.tickets_overview.completed")}
          value={String(formatNumber(Number(ticketsOverView?.completed_tickets))) || "0"}
          valueColors="black"
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("view_user.tickets_overview.active")}
          value={String(formatNumber(Number(ticketsOverView?.active_tickets))) || "0"}
          valueColors="blue.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("view_user.tickets_overview.overdue")}
          value={String(formatNumber(Number(ticketsOverView?.overdue_tickets))) || "0"}
          valueColors="red.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("view_user.tickets_overview.avg_response_time")}
          value={ticketsOverView?.avg_response_time || "0"}
          valueColors="green.500"
          isLoading={isLoading}
        />
      </GridItem>
    </SimpleGrid>
  );
}
