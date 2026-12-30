import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetCompaniesStats } from "../hooks/companiesQueries";

export default function CompaniesOverview() {
  const { t } = useTranslation("companies");
  const { data, isFetching } = useGetCompaniesStats({});
  const stats = data?.data?.data;

  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 4,
      }}
      gap={4}
    >
      <GridItem>
        <BasicCard
          title={t("overview.total_companies")}
          value={stats?.total_companies || "0"}
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.total_sites")}
          value={stats?.total_sites || "0"}
          valueColors="green.500"
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.industries")}
          value={stats?.industries || "0"}
          valueColors="purple.500"
          isLoading={isFetching}
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("overview.active_users")}
          value={stats?.active_users || "0"}
          valueColors="red.500"
          isLoading={isFetching}
        />
      </GridItem>
    </SimpleGrid>
  );
}
