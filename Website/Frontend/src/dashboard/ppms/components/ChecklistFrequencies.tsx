import { Badge, HStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";

/**
 * CLS-06: how often a checklist runs is set on the PPM plans that use it. The checklist only
 * shows it, and a checklist that no plan uses has none.
 */
export default function ChecklistFrequencies({
  frequencies,
}: {
  frequencies?: number[] | null;
}) {
  const { t } = useTranslation("ppms");
  const enumLabel = useEnumLabel();

  if (!frequencies?.length) {
    return <Text color="fg.muted">{t("checklist_table.not_on_a_plan")}</Text>;
  }

  return (
    <HStack gap={1} wrap="wrap">
      {frequencies.map((frequency) => (
        <Badge key={frequency} variant="outline">
          {t(`frequencies.${frequency}`, { defaultValue: enumLabel("frequency", frequency) })}
        </Badge>
      ))}
    </HStack>
  );
}
