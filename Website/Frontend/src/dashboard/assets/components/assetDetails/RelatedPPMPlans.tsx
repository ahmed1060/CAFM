import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Badge, HStack, Text, VStack } from "@chakra-ui/react";
import type { AssetsType } from "../../types/assets.types";
import { ppmsStatusOptions } from "@/dashboard/ppms/utils/ppms.constants";
import { useTranslation } from "react-i18next";
import { VirtualizedList } from "@/core/utils/VirtualizedList";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

export default function RelatedPPMPlans({
  ppmPlans,
}: {
  ppmPlans: AssetsType["ppm_plans"];
}) {
  const { t, i18n } = useTranslation("assets");
  const planStatuses = useEnumOptions(ppmsStatusOptions);
  const currentLang = (i18n.language || "en") as "en" | "ar";

  return (
    <BaseCard
      title={t("details.related_ppm_plans")}
      maxH="460px"
      display="flex"
      flexDirection="column">
      <VStack gap="2" alignItems="stretch" pt="2" flex={1} overflowY="auto">
        <VirtualizedList
          items={ppmPlans}
          height={300}
          itemHeight={20}
          renderItem={(plan) => {
            const status = planStatuses.find(
              (s) => s.value === plan.status,
            );
            return (
              <HStack
                key={plan.id}
                bg="blue.50"
                border="1px solid {colors.blue.100}"
                justifyContent="space-between"
                p="2"
                rounded="lg">
                <VStack gap="1" alignItems="flex-start">
                  <Text fontSize="sm" fontWeight="medium" color="blue.700">
                    {plan.name?.[currentLang] || plan.name?.en}
                  </Text>
                  {/* V7: a plan by running hours is counted per machine, in the Running hours card. */}
                  {(plan.next_due || !(plan.hours_interval || plan.calendar_every)) && (
                    <Text fontSize="xs" color="blue.500">
                      {t("details.due")}: {plan.next_due || "N/A"}
                    </Text>
                  )}
                </VStack>
                <Badge colorPalette={status?.color}>{status?.label}</Badge>
              </HStack>
            );
          }}
        />
      </VStack>
    </BaseCard>
  );
}
