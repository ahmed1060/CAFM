import { GridItem, SimpleGrid } from "@chakra-ui/react";
import TrendChart from "./TrendChart";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import SourceChart from "./SourceChart";
import UrgencyChart from "./UrgencyChart";
import type { Charts } from "../../types/dashboard.types";
import { useTranslation } from "react-i18next";

interface ChartsOverviewProps {
  charts?: Charts;
}

export default function ChartuuusOverview({ charts }: ChartsOverviewProps) {
  const { t } = useTranslation();
  return (
    <SimpleGrid columns={{ base: 1, md: 2, xl: 3 }} my="4" gap={4}>
      <GridItem>
        <BaseCard title={t("reports_dashboard.charts.sla_compliance_trend")}>
          <TrendChart data={charts?.sla_compliance_trend ?? []} />
        </BaseCard>
      </GridItem>
      <GridItem>
        <BaseCard title={t("reports_dashboard.charts.source")}>
          <SourceChart source={charts?.source} />
        </BaseCard>
      </GridItem>
      <GridItem>
        <BaseCard title={t("reports_dashboard.charts.urgency")}>
          <UrgencyChart urgency={charts?.urgency} />
        </BaseCard>
      </GridItem>
    </SimpleGrid>
  );
}
