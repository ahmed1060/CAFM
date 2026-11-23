import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import BaseCard from "../cards/BaseCard";
import { useTranslation } from "react-i18next";
interface FiltersContainerProps {
  children: React.ReactNode;
  count: number;
  total: number;
  showActions?: boolean;
  showReset?: boolean;
  resetDisabled?: boolean;
  onApply?: () => void;
  onReset?: () => void;
}
export default function FiltersContainer({
  children,
  count,
  total,
  showActions,
  showReset,
  resetDisabled,
  onApply,
  onReset,
}: FiltersContainerProps) {
  const { t } = useTranslation("", {
    keyPrefix: "filters",
  });
  const { t: t2 } = useTranslation("");
  return (
    <BaseCard title={t("filters")} titleProps={{ fontSize: "md" }}>
      <VStack alignItems="stretch" gap="4">
        {children}
        <HStack justifyContent="space-between" alignItems="center">
          {total !== null && (
            <Text fontSize="sm" color="gray.500">
              {t2("showing", { count, total })}
            </Text>
          )}
          {!showActions && showReset && (
            <Button
              variant="outline"
              colorPalette="red"
              size="sm"
              disabled={resetDisabled}
              onClick={onReset}>
              {t("reset")}
            </Button>
          )}
          {showActions && (
            <HStack justifyContent="flex-end">
              <Button
                variant="outline"
                colorPalette="red"
                size="sm"
                onClick={onReset}
              >
                {t("reset")}
              </Button>
              <Button size="sm" onClick={onApply}>
                {t("apply_filters")}
              </Button>
            </HStack>
          )}
        </HStack>
      </VStack>
    </BaseCard>
  );
}
