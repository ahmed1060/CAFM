import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { UsersStatsTypes } from "../types/users.types";



export default function UsersOverview({
  stats,
  isLoading,
}: {
  stats: UsersStatsTypes | undefined;
  isLoading: boolean;
}) {
  const { t } = useTranslation("users");
  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 3,
        "2xl": 6,
      }}
      w="full"
      gap={4}
    >
      <GridItem>
        <BasicCard
          title={t("overview.total_users")}
          value={`${stats?.total_users}` || "0"}
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("overview.active")}
          value={`${stats?.active}` || "0"}
          valueColors="green.500"
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("overview.site_managers")}
          value={`${stats?.site_managers}` || "0"}
          valueColors="blue.500"
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("overview.supervisors")}
          value={`${stats?.supervisors}` || "0"}
          valueColors="brand.500"
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("overview.technicians")}
          value={`${stats?.technicians}` || "0"}
          valueColors="green.500"
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          title={t("overview.clients")}
          value={`${stats?.clients}` || "0"}
          valueColors="gray.500"
          isLoading={isLoading}
        />
      </GridItem>
    </SimpleGrid>
  );
}
