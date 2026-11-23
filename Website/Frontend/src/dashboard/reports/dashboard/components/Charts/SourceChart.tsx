import { Chart, useChart } from "@chakra-ui/charts";
import { Box, HStack, Text } from "@chakra-ui/react";
import { Pie, PieChart, Sector, Tooltip } from "recharts";
import type { SourceChart as SourceChartType } from "../../types/dashboard.types";

interface SourceChartProps {
  source?: SourceChartType;
}

export default function SourceChart({ source }: SourceChartProps) {
  const sourceData = source
    ? [
        {
          name: source.ppm.label,
          value: source.ppm.percentage,
          color: "green.solid",
        },
        {
          name: source.cm.label,
          value: source.cm.percentage,
          color: "blue.solid",
        },
      ]
    : [];

  const chart = useChart({ data: sourceData });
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
      <HStack justify="center" my={2} gap="2" flexWrap={"wrap"}>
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
