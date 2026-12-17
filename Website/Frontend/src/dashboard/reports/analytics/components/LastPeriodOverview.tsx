import { GridItem, SimpleGrid } from "@chakra-ui/react";
import DetailsCard from "./DetailsCard";
import { analyticsStats } from "../utils/analytics.constants";
import type { AnalyticsKpis } from "../types/analytics.types";
import { useTranslation } from "react-i18next";

interface LastPeriodOverviewProps {
  kpis?: AnalyticsKpis;
}

export default function LastperiodOverview({ kpis }: LastPeriodOverviewProps) {
  const { t } = useTranslation();
  const cardsData = [
    {
      ...analyticsStats[0],
      value: kpis?.total_requests ?? 0,
      description: t("reports_analytics.overview.total_requests.title"),
      period: t("reports_analytics.overview.period"),
    },
    {
      ...analyticsStats[1],
      value: kpis?.completion_rate ?? 0,
      description: t("reports_analytics.overview.completion_rate.title"),
      period: t("reports_analytics.overview.period"),
    },
    {
      ...analyticsStats[2],
      value: kpis?.avg_response_time_minutes ?? 0,
      description: t("reports_analytics.overview.avg_response_time.title"),
      period: t("reports_analytics.overview.period"),
    },
    {
      ...analyticsStats[3],
      value: kpis?.sla_compliance_percent ?? 0,
      description: t("reports_analytics.overview.sla_compliance.title"),
      // P1-29: work with no SLA is not counted as on time; say how much was left out.
      period: kpis?.no_sla_count
        ? t("reports_analytics.overview.sla_compliance.no_sla", {
            count: kpis.no_sla_count,
          })
        : t("reports_analytics.overview.period"),
    },
  ];

  return (
    <SimpleGrid
      columns={{ base: 1, sm: 2, md: 3, lg: 3, xl: 4 }}
      gap="3"
      my="4"
    >
      {cardsData.map((e, index) => (
        <GridItem key={`${e.description}-${index}`}>
          <DetailsCard
            mainColor={e.mainColor}
            icon={e.icon}
            value={e.value}
            valueSign={e.valueSign}
            description={e.description}
            period={e.period}
            trendIcon={e.trendIcon}
            trendValue={e.trendValue}
            trendSign={e.trendSign}
          />
        </GridItem>
      ))}
    </SimpleGrid>
  );
}
