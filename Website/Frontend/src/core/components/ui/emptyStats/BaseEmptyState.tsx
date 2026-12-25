import { useTranslation } from "react-i18next";
import { EmptyState, VStack } from "@chakra-ui/react";
import { MdOutlineHourglassEmpty } from "react-icons/md";

interface BaseEmptyStateProps {
  title?: string;
  description?: string;
}

export default function BaseEmptyState({
  title,
  description,
}: BaseEmptyStateProps) {
  const { t } = useTranslation();
  return (
    <EmptyState.Root>
      <EmptyState.Content>
        <EmptyState.Indicator>
          <MdOutlineHourglassEmpty />
        </EmptyState.Indicator>
        <VStack textAlign="center">
          <EmptyState.Title>{title ?? t("empty.title")}</EmptyState.Title>
          <EmptyState.Description>{description ?? t("empty.description")}</EmptyState.Description>
        </VStack>
      </EmptyState.Content>
    </EmptyState.Root>
  );
}
