import { EmptyState, VStack } from "@chakra-ui/react";
import { MdOutlineHourglassEmpty } from "react-icons/md";

interface BaseEmptyStateProps {
  title?: string;
  description?: string;
}

export default function BaseEmptyState({
  title = "No Data",
  description = "No data available",
}: BaseEmptyStateProps) {
  return (
    <EmptyState.Root>
      <EmptyState.Content>
        <EmptyState.Indicator>
          <MdOutlineHourglassEmpty />
        </EmptyState.Indicator>
        <VStack textAlign="center">
          <EmptyState.Title>{title}</EmptyState.Title>
          <EmptyState.Description>{description}</EmptyState.Description>
        </VStack>
      </EmptyState.Content>
    </EmptyState.Root>
  );
}
