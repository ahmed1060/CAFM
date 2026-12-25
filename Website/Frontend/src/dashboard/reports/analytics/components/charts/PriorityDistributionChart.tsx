import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Chart, useChart } from "@chakra-ui/charts";
import { Box, HStack, Text, VStack } from "@chakra-ui/react";
import { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { Pie, PieChart, Sector, Tooltip } from "recharts";
import type { PriorityDistributionItem } from "../../types/analytics.types";

interface PriorityDistributionChartProps {
  priorityDistribution?: PriorityDistributionItem[];
}

const PRIORITY_COLORS: Record<number, string> = {
  1: "red.solid",
  2: "orange.solid",
  3: "yellow.solid",
  4: "green.solid",
};

export default function PriorityDistributionChart({
  priorityDistribution,
}: PriorityDistributionChartProps) {
  const { t } = useTranslation();
  const enumLabel = useEnumLabel();
  const chartData = useMemo(
    () =>
      priorityDistribution?.map((item) => ({
        name: enumLabel("work_order_priority", item.priority, item.label),
        value: item.percent,
        color: PRIORITY_COLORS[item.priority] ?? "gray.solid",
      })) ?? [],
    [priorityDistribution, enumLabel],
  );
  const chart = useChart({ data: chartData });

  return (
    <BaseCard title={t("reports_analytics.charts.priority_distribution")}>
      <HStack fontSize={{ base: "xs", md: "xs", "2xl": "sm" }} gap="4">
        <Chart.Root boxSize="200px" chart={chart} mx="auto" p="0" m={0}>
          <PieChart responsive>
            <Tooltip
              cursor={false}
              animationDuration={100}
              content={<Chart.Tooltip hideLabel />}
            />
            <Pie
              innerRadius={40}
              outerRadius={70}
              isAnimationActive
              data={chart.data}
              dataKey={chart.key("value")}
              nameKey={chart.key("name")}
              labelLine={{ strokeWidth: 1 }}
              strokeWidth={5}
              animationDuration={1200}
              animationBegin={200}
              shape={(props) => (
                <Sector {...props} fill={chart.color(props.payload!.color)} />
              )}
              label={(props) => (
                <text
                  x={props.x}
                  y={props.y}
                  fill={chart.color(props.payload!.color)}
                  fontSize={12}
                >
                  {props.value}
                </text>
              )}
            />
          </PieChart>
        </Chart.Root>
        <VStack
          justify="center"
          my={2}
          gap="2"
          flexWrap={"wrap"}
          w="full"
          align={"center"}
        >
          {chart.data.map((item, index) => (
            <HStack
              key={index}
              gap={2}
              flexWrap={"wrap"}
              justifyContent={"space-between"}
              w="full"
            >
              <HStack>
                <Box
                  w="10px"
                  h="10px"
                  borderRadius="full"
                  bg={chart.color(item.color)}
                />
                <Text fontWeight={"sm"}>{item.name} </Text>
              </HStack>
              <Text fontSize="xs" color="gray.600" fontWeight={"bold"}>
                {item.value}%
              </Text>
            </HStack>
          ))}
        </VStack>
      </HStack>
    </BaseCard>
  );
}
