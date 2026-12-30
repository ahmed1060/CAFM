import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useGetAssetsStats } from "../hooks/assetsQueries";
import type { AssetsFiltersType } from "../types/assets.types";
import { useTranslation } from "react-i18next";

export default function AssetsOverview({
  params,
}: {
  params: AssetsFiltersType;
}) {
  const { t } = useTranslation("assets");
  const { data, isFetching } = useGetAssetsStats(params);
  const stats = data?.data?.data;

  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 4,
        "2xl": 5,
      }}
      gap={4}
      mb={2}
    >
      <GridItem>
        <BasicCard
          title={t("overview.total_assets")}
          value={stats?.total?.toString() || "0"}
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.operational")}
          value={stats?.operational?.toString() || "0"}
          valueColors="green.500"
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.critical")}
          value={stats?.critical?.toString() || "0"}
          valueColors="red.500"
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.offline")}
          value={stats?.offline?.toString() || "0"}
          valueColors="green.800"
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.under_maintenance")}
          value={stats?.under_maintenance?.toString() || "0"}
          valueColors="purple.500"
          isLoading={isFetching}
        />
      </GridItem>
    </SimpleGrid>
  );
}
