import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetPpmsStats } from "../hooks/ppmsQueries";

export default function PPMsOverview() {
  const { t } = useTranslation("ppms");
  const { data, isFetching } = useGetPpmsStats({});
  const stats = data?.data?.data;

  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 3,
        xl: 4,
      }}
      gap={4}
    >
      <GridItem>
        <BasicCard
          title={t("plans_overview.total_plans")}
          value={stats?.total?.toString() || "0"}
          isLoading={isFetching}
          valueColors="blue.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("plans_overview.active_plans")}
          value={stats?.active?.toString() || "0"}
          isLoading={isFetching}
          valueColors="green.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("plans_overview.overdue")}
          value={stats?.overdue?.toString() || "0"}
          isLoading={isFetching}
          valueColors="red.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("plans_overview.due_this_week")}
          value={stats?.due_this_week?.toString() || "0"}
          isLoading={isFetching}
          valueColors="orange.500"
        />
      </GridItem>
    </SimpleGrid>
  );
}
