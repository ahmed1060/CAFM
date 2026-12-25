import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import { Chart, useChart } from "@chakra-ui/charts";
import { Box, HStack, Text } from "@chakra-ui/react";
import { Pie, PieChart, Sector, Tooltip } from "recharts";
import type { UrgencyChart as UrgencyChartType } from "../../types/dashboard.types";

interface UrgencyChartProps {
  urgency?: UrgencyChartType;
}

const urgencyColors: Record<keyof UrgencyChartType, string> = {
  "1": "red.solid",
  "2": "orange.solid",
  "3": "yellow.solid",
  "4": "green.solid",
};

export default function UrgencyChart({ urgency }: UrgencyChartProps) {
  const enumLabel = useEnumLabel();
  const urgencyData = urgency
    ? (Object.keys(urgencyColors) as Array<keyof UrgencyChartType>).map((key) => ({
        name: enumLabel("work_order_priority", key, urgency[key].label),
        value: urgency[key].percentage,
        color: urgencyColors[key],
      }))
    : [];

  const chart = useChart({ data: urgencyData });
  return (
    <Box
      w="100%"
      h="230px"
      mt={4}
      fontSize={{ base: "xs", md: "xs", "2xl": "sm" }}
    >
      <Chart.Root boxSize="200px" chart={chart} mx="auto">
        <PieChart responsive>
          <Tooltip
            cursor={false}
            animationDuration={100}
            content={<Chart.Tooltip hideLabel />}
          />
          <Pie
            innerRadius={50}
            outerRadius={80}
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

      <HStack justify="center"  gap="2" flexWrap={"wrap"}>
        {chart.data.map((item, index) => (
          <HStack key={index} gap={2} flexWrap={"wrap"}>
            <Box
              w="10px"
              h="10px"
              borderRadius="full"
              bg={chart.color(item.color)}
            />
            <Text fontSize="xs" color="gray.600">
              {item.name} ({item.value}%)
            </Text>
          </HStack>
        ))}
      </HStack>
    </Box>
  );
}
