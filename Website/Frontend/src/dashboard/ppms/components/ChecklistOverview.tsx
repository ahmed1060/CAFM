import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetChecklistStats } from "../hooks/ppmsQueries";

export default function ChecklistOverview() {
  const { t } = useTranslation("ppms");
  const { data, isFetching } = useGetChecklistStats({});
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
          title={t("checklist_overview.total_templates")}
          value={stats?.total_templates?.toString() || "0"}
          isLoading={isFetching}
          valueColors="blue.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("checklist_overview.daily_checks")}
          value={stats?.daily_checks?.toString() || "0"}
          isLoading={isFetching}
          valueColors="green.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("checklist_overview.weekly_monthly")}
          value={stats?.weekly_monthly?.toString() || "0"}
          isLoading={isFetching}
          valueColors="purple.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("checklist_overview.quarterly")}
          value={stats?.quarterly_plus?.toString() || "0"}
          isLoading={isFetching}
          valueColors="orange.500"
        />
      </GridItem>
    </SimpleGrid>
  );
}
