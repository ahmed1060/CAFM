import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Chart, useChart } from "@chakra-ui/charts";
import {
  Area,
  AreaChart,
  CartesianGrid,
  Legend,
  ResponsiveContainer, 
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import type { MonthlyPerformanceTrend } from "../../types/analytics.types";
import { useTranslation } from "react-i18next";

interface PerformanceChartProps {
  trends?: MonthlyPerformanceTrend[];
}

export default function PerformanceChart({ trends }: PerformanceChartProps) {
  const { t } = useTranslation();
  const chartData =
    trends?.map((item) => ({
      month: item.month,
      PPM: item.ppm_count,
      CM: item.cm_count,
      Completed: item.completed_count,
    })) ?? [];

  const chart = useChart({
    data: chartData,
    series: [
      { name: "PPM", label: "PPM", color: "#0f9bb1ff" },
      { name: "CM", label: t("reports_analytics.charts.corrective"), color: "#34d18dff" },
      { name: "Completed", label: t("reports_analytics.charts.completed"), color: "#52e287ff" },
    ],
  });

  return (
    <BaseCard title={t("reports_analytics.charts.monthly_performance_trends")}>
      <Chart.Root
        chart={chart}
        mt={4}
        style={{ width: "100%", height: "300px", overflow: "hidden" }} 
      >
        <ResponsiveContainer width="100%" height="100%">
          <AreaChart
            data={chart.data}
            margin={{ top: 10, right: 10, left: -20, bottom: 0 }}
          >
            <CartesianGrid
              stroke="#e2e8f0"
              vertical={true}
              strokeDasharray="3 3"
            />

            <XAxis
              dataKey={chart.key("month")}
              tick={{ fontSize: 12, fill: "#969696" }}
              tickLine={false}
              axisLine={{ stroke: "#969696" }}
              dy={10}
            />

            <YAxis
              tick={{ fontSize: 12, fill: "#969696" }}
              tickLine={false}
              axisLine={{ stroke: "#969696" }}
            />

            <Tooltip
              content={<Chart.Tooltip />}
              cursor={{ stroke: "#cbd5e0", strokeWidth: 1 }}
            />

            <Legend
              verticalAlign="top"
              align="right"
              iconType="circle"
              wrapperStyle={{ paddingBottom: "20px" }}
            />

            <defs>
              {chart.series.map((item) => (
                <linearGradient
                  key={item.name}
                  id={`${item.name}-grad`}
                  x1="0"
                  y1="0"
                  x2="0"
                  y2="1"
                  gradientUnits="userSpaceOnUse"
                >
                  <stop
                    offset="50%"
                    stopColor={chart.color(item.color)}
                    stopOpacity={1}
                  />
                  <stop
                    offset="90%"
                    stopColor={chart.color(item.color)}
                    stopOpacity={0.6}
                  />
                </linearGradient>
              ))}
            </defs>

            {chart.series.map((item) => (
              <Area
                key={item.name}
                name={String(item.label)}
                type="monotone"
                dataKey={chart.key(item.name)}
                stackId="0"
                stroke={chart.color(item.color)}
                fill={`url(#${item.name}-grad)`}
                strokeWidth={0}
                activeDot={{ r: 4, strokeWidth: 0 }}
              />
            ))}
          </AreaChart>
        </ResponsiveContainer>
      </Chart.Root>
    </BaseCard>
  );
}