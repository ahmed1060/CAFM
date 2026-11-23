import { HStack, Text } from "@chakra-ui/react";
import PercentageLabel from "./PercentageLabel";

interface LineStatisticsProps {
  title: string;
  value: string;
  percentage: number;
}
export default function LineStatistics({
  title,
  value,
  percentage,
}: LineStatisticsProps) {
  return (
    <HStack justifyContent="space-between" gap="2">
      <Text color="gray.500">{title}</Text>
      <HStack gap="3" alignItems="center">
        <Text fontSize="lg" fontWeight="medium">
          {value}
        </Text>
        <PercentageLabel percentage={percentage} />
      </HStack>
    </HStack>
  );
}
