import { HStack, Text } from "@chakra-ui/react";
import { FaArrowTrendUp, FaArrowTrendDown } from "react-icons/fa6";

export default function PercentageLabel({
  percentage,
}: {
  percentage: number;
}) {
  return (
    <HStack color={percentage > 0 ? "green.500" : "red.500"}>
      {percentage > 0 ? <FaArrowTrendUp /> : <FaArrowTrendDown />}
      <Text>{percentage.toString().replace("-", "")}%</Text>
    </HStack>
  );
}
