import { Badge, HStack, Text } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import { intervalText } from "@/dashboard/assets/industrial/industrialFormat";
import type { ChecklistScheduleType } from "../types/ppms.types";

/**
 * CLS-06: how often a checklist runs is set on the PPM plans that use it. The checklist only
 * shows it, and a checklist that no plan uses has none. A machine plan shows its own interval
 * ("500 h or 6 months"): its frequency is only the unit of the calendar limit.
 */
export default function ChecklistFrequencies({
  schedules,
}: {
  schedules?: ChecklistScheduleType[] | null;
}) {
  const { t } = useTranslation("ppms");
  const { t: tAssets } = useTranslation("assets");
  const enumLabel = useEnumLabel();

  if (!schedules?.length) {
    return <Text color="fg.muted">{t("checklist_table.not_on_a_plan")}</Text>;
  }

  const textOf = (schedule: ChecklistScheduleType) =>
    schedule.hours_interval || schedule.calendar_every
      ? intervalText(tAssets, schedule)
      : t(`frequencies.${schedule.frequency}`, {
          defaultValue: enumLabel("frequency", schedule.frequency),
        });

  return (
    <HStack gap={1} wrap="wrap">
      {[...new Set(schedules.map(textOf))].map((text) => (
        <Badge key={text} variant="outline">
          {text}
        </Badge>
      ))}
    </HStack>
  );
}
