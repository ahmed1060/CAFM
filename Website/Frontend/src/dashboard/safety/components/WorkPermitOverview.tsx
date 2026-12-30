import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetWorkPermitsStats } from "../hooks/safetyQueries";

export default function WorkPermitOverview() {
  const { t } = useTranslation("safety");
  const { data: statsData, isLoading } = useGetWorkPermitsStats();
  const stats = statsData?.data?.data;

  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 3,
      }}
      gap={4}
    >
      <GridItem>
        <BasicCard
          title={t("work_permit.overview.total_checklists")}
          value={stats?.total_checklists?.toString() ?? "0"}
          valueColors="black.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("work_permit.overview.mandatory")}
          value={stats?.mandatory?.toString() ?? "0"}
          valueColors="red.500"
          isLoading={isLoading}
        />
      </GridItem>
      {/* <GridItem>
        <BasicCard
          title={t("work_permit.overview.total_completions")}
          value={stats?.total_completions?.toString() ?? "0"}
          valueColors="green.500"
          isLoading={isLoading}
        />
      </GridItem> */}
      <GridItem>
        <BasicCard
          title={t("work_permit.overview.linked_assets")}
          value={stats?.linked_assets?.toString() ?? "0"}
          valueColors="orange.500"
          isLoading={isLoading}
        />
      </GridItem>
    </SimpleGrid>
  );
}
