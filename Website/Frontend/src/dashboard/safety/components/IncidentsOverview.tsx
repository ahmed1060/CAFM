import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetIncidentsStats } from "../hooks/safetyQueries";

import { useParams } from "react-router-dom";

export default function IncidentsOverview({ siteId }: { siteId?: string } = {}) {
  const { id } = useParams();
  const currentSiteId = siteId || id;
  const { t } = useTranslation("safety");
  const { data: statsData, isLoading } = useGetIncidentsStats(
    currentSiteId ? { site_id: currentSiteId } : undefined,
  );
  const stats = statsData?.data?.data;
  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 3,
        xl: 4,
        "2xl": 5,
      }}
      gap={4}
    >
      <GridItem>
        <BasicCard
          title={t("incidents.overview.total_incidents")}
          value={stats?.total?.toString() ?? "0"}
          valueColors="blue.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("incidents.overview.critical_serious")}
          value={stats?.critical?.toString() ?? "0"}
          valueColors="red.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("incidents.overview.under_investigation")}
          value={stats?.investigating?.toString() ?? "0"}
          valueColors="orange.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("incidents.overview.resolved")}
          value={stats?.resolved?.toString() ?? "0"}
          valueColors="green.500"
          isLoading={isLoading}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("incidents.overview.this_month")}
          value={stats?.this_month?.toString() ?? "0"}
          valueColors="purple.500"
          isLoading={isLoading}
        />
      </GridItem>
    </SimpleGrid>
  );
}
