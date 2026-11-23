import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";

export default function SiteOverview({
  site,
  isLoading,
}: {
  site: any;
  isLoading: boolean;
}) {
  const { t } = useTranslation("sites");
  return (
    <SimpleGrid
      columns={{
        base: 1,
        md: 2,
        lg: 4,
        "2xl": 5,
      }}
      gap={2}
      my={2}
    >
      <GridItem>
        <BasicCard
          title={t("details.total_assets")}
          value={`${site?.active_assets_count}` || "0"}
          isLoading={isLoading}
          valueColors="blue.500"
        />
      </GridItem>

      <GridItem>
        <BasicCard
          valueColors="green.500"
          title={t("details.employees")}
          value={`${site?.users_count}` || "0"}
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          valueColors="yellow.500"
          title={t("details.open_requests")}
          value={`${site?.open_requests_count}` || "0"}
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          valueColors="red.500"
          title={t("details.overdue_ppm")}
          value={`${site?.overdue_ppm_count}` || "0"}
          isLoading={isLoading}
        />
      </GridItem>

      <GridItem>
        <BasicCard
          valueColors="black"
          title={t("details.zones")}
          value={`${site?.zones_count}` || "0"}
          isLoading={isLoading}
        />
      </GridItem>
    </SimpleGrid>
  );
}
