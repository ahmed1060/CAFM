import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, HStack, Text } from "@chakra-ui/react";
import { useMemo } from "react";
import { useTranslation } from "react-i18next";
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ResponsiveContainer,
} from "recharts";
import type { SiteComparisonItem } from "../../types/analytics.types";

interface SiteComparisonChartProps {
  siteComparison?: SiteComparisonItem[];
}

export default function SiteComparisonChart({
  siteComparison,
}: SiteComparisonChartProps) {
  const { t, i18n } = useTranslation();
  const isRtl = i18n.dir() === "rtl";
  const data = useMemo(
    () =>
      siteComparison?.map((item) => ({
        site:
          i18n.language.startsWith("ar") ? item.site_name.ar : item.site_name.en,
        requests: item.total_requests,
        completed: item.completed_count,
      })) ?? [],
    [i18n.language, siteComparison],
  );
  const maxRequests = useMemo(
    () => Math.max(...data.map((item) => item.requests), 0),
    [data],
  );
  const barRadius = useMemo<[number, number, number, number]>(
    () => (isRtl ? [4, 0, 0, 4] : [0, 4, 4, 0]),
    [isRtl],
  );

  return (
    <BaseCard
      title={t("reports_analytics.charts.site_comparison")}
      fontSize={"xs"}
      minH="500px"
      maxH="700px"
      h="full"
    >
      <ResponsiveContainer width={"100%"} height={"100%"}>
        <BarChart
          data={data}
          layout="vertical"
          barCategoryGap={"30%"}
          height={100}
          style={{ outline: "none" }}
        >
          <CartesianGrid stroke="#e2e8f0" strokeDasharray="3 3" />
          <XAxis
            type="number"
            domain={[0, Math.max(10, Math.ceil(maxRequests * 1.1))]}
            reversed={isRtl}
          />
          <YAxis
            type="category"
            dataKey="site"
            orientation={isRtl ? "right" : "left"}
            axisLine={true}
            tickLine={true}
            tick={{ fontSize: 12, fill: "#64748b" }}
            width={120}
            style={{ outline: "none" }}
          />
          <Tooltip
            cursor={{ fill: "#f1f5f9" }}
            contentStyle={{
              borderRadius: "8px",
              border: "none",
              boxShadow: "0 4px 6px -1px rgb(0 0 0 / 0.1)",
            }}
          />
          <Legend
            fontSize={"xs"}
            verticalAlign="bottom"
            height={36}
            content={() => (
              <HStack justify="center" mt={4} gap={6}>
                <HStack>
                  <Box w={3} h={3} borderRadius="sm" bg="blue.500" />
                  <Text fontSize="sm" color="gray.600">
                    {t("reports_analytics.overview.total_requests.title")}
                  </Text>
                </HStack>
                <HStack>
                  <Box w={3} h={3} borderRadius="sm" bg="green.500" />
                  <Text fontSize="sm" color="gray.600">
                    {t("reports_analytics.charts.completed")}
                  </Text>
                </HStack>
              </HStack>
            )}
          />
          <Bar
            dataKey="requests"
            fill="#3b82f6"
            radius={barRadius}
            barSize={14}
          />
          <Bar
            dataKey="completed"
            fill="#22c55e"
            radius={barRadius}
            barSize={14}
          />
        </BarChart>
      </ResponsiveContainer>
    </BaseCard>
  );
}
