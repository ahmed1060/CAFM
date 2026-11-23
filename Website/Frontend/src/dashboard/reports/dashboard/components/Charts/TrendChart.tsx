import {
  LineChart,
  Line,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ResponsiveContainer,
} from "recharts";
import { Box, HStack, Text } from "@chakra-ui/react";
import type { SLAComplianceTrend } from "../../types/dashboard.types";
import { useTranslation } from "react-i18next";

interface TrendChartProps {
  data: SLAComplianceTrend[];
}

const TARGET_PERCENT = 90;

export default function TrendChart({ data }: TrendChartProps) {
  const { t } = useTranslation();
  const chartData = data.map((item) => ({
    month: item.month,
    actual: item.percent,
    target: TARGET_PERCENT,
  }));
  return (
    <Box
      w="100%"
      h="230px"
      mt={4}
      fontSize={{ base: "xs", md: "xs", "2xl": "sm" }}
    >
      <ResponsiveContainer width="100%" height="100%">
        <LineChart
          data={chartData}
          margin={{ top: 5, right: 10, left: -10, bottom: 5 }}
        >
          <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
          <XAxis
            dataKey="month"
            tick={{ fontSize: 10 }}
            tickLine={false}
            stroke="#969696"
          />
          <YAxis
            tick={{ fontSize: 10 }}
            domain={[0, 100]}
            tickLine={false}
            stroke="#969696"
          />
          <Tooltip />
          <Legend
            iconSize={10}
            layout="horizontal"
            verticalAlign="bottom"
            content={() => (
              <HStack justify="center" mt={2} gap={4}>
                <HStack gap={1}>
                  <Box w={3} h={3} borderRadius="full" bg="teal.500" />
                  <Text fontSize="xs" color="gray.600">
                    {t("reports_dashboard.charts.actual")}
                  </Text>
                </HStack>
                <HStack gap={1}>
                  <Box w={3} h={3} bg="red.500" />
                  <Text fontSize="xs" color="gray.600">
                    {t("reports_dashboard.charts.target", {
                      percent: TARGET_PERCENT,
                    })}
                  </Text>
                </HStack>
              </HStack>
            )}
          />
          <Line
            type="monotone"
            dataKey="actual"
            stroke="#0d9488"
            strokeWidth={2}
            dot={false}
          />
          <Line
            type="monotone"
            dataKey="target"
            stroke="#ef4444"
            strokeDasharray="4 5"
            strokeWidth={2}
            dot={false}
          />
        </LineChart>
      </ResponsiveContainer>
    </Box>
  );
}
