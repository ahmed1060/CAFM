import { BarChart, Bar, XAxis, Tooltip } from "recharts";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { useMemo } from "react";
import { useTranslation } from "react-i18next";
import type { ResolutionTimeDistributionItem } from "../../types/analytics.types";

interface ResolutionTimeChartProps {
  resolutionTimeDistribution?: ResolutionTimeDistributionItem[];
}

export default function ResolutionTimeChart({
  resolutionTimeDistribution,
}: ResolutionTimeChartProps) {
  const { t } = useTranslation();
  const data = useMemo(
    () =>
      resolutionTimeDistribution?.map((item) => ({
        average: item.bucket,
        value: item.count,
      })) ?? [],
    [resolutionTimeDistribution],
  );

  return (
    <BaseCard
      title={t("reports_analytics.charts.resolution_time")}
      fontSize={"xs"}
      fontWeight={"medium"}
    >
      <BarChart
        style={{
          width: "100%",
          maxWidth: "500px",
          maxHeight: "50vh",
          aspectRatio: 1.618,
        }}
        responsive
        data={data}
        margin={{
          top: 5,
          right: 0,
          left: 0,
          bottom: 5,
        }}
      >
        <XAxis dataKey="average" />
        <Tooltip />
        <Bar
          barSize={50}
          dataKey="value"
          fill="#7771ddff"
          radius={[5, 5, 0, 0]}
        />
      </BarChart>
    </BaseCard>
  );
}
