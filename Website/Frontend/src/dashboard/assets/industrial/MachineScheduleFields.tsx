// V7 / CAFM Industrial (S5): the trigger of a PPM plan, in the plan form's Schedule card.
// Calendar (classic): the plan as before, one due date for the plan (hours_interval and
// calendar_every both empty). The three others count per machine from when the PPM was last done on
// it (S4): running hours, calendar every N × the frequency chosen above, or whichever comes first.
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { HStack, Input, SimpleGrid, Text } from "@chakra-ui/react";
import { type Control, useController, useWatch } from "react-hook-form";
import { useTranslation } from "react-i18next";

type Trigger = "classic" | "hours" | "calendar" | "whichever";

const UNIT_KEYS: Record<number, string> = { 1: "days", 2: "weeks", 3: "months", 4: "quarters", 5: "years" };

// eslint-disable-next-line @typescript-eslint/no-explicit-any
export default function MachineScheduleFields({ control }: { control: Control<any> }) {
  const { t } = useTranslation("assets");
  // An emptied field stays "" (not null), so the trigger doesn't change under the user; "" can't be saved.
  const filled = (v: unknown) => v !== "" || t("industrial.schedule.required");
  const hours = useController({ control, name: "hours_interval", rules: { validate: filled } });
  const every = useController({ control, name: "calendar_every", rules: { validate: filled } });
  const frequency = Number(useWatch({ control, name: "frequency" }) ?? 3);

  const hasHours = hours.field.value !== null && hours.field.value !== undefined;
  const hasEvery = every.field.value !== null && every.field.value !== undefined;
  const trigger: Trigger = hasHours && hasEvery ? "whichever" : hasHours ? "hours" : hasEvery ? "calendar" : "classic";

  const choose = (next: Trigger) => {
    hours.field.onChange(next === "hours" || next === "whichever" ? (hasHours && hours.field.value !== "" ? hours.field.value : 500) : null);
    every.field.onChange(next === "calendar" || next === "whichever" ? (hasEvery && every.field.value !== "" ? every.field.value : 1) : null);
  };
  const toNumber = (v: string) => (v === "" ? "" : Math.max(1, Math.round(Number(v))));

  return (
    <SimpleGrid columns={{ base: 1, md: 3 }} gap={4}>
      <BaseField label={t("industrial.schedule.trigger")} helperText={t(`industrial.schedule.help.${trigger}`)}>
        <BaseSelect
          options={(["classic", "hours", "calendar", "whichever"] as Trigger[]).map((v) => ({
            label: t(`industrial.schedule.triggers.${v}`),
            value: v,
          }))}
          value={[trigger]}
          onValueChange={(e) => choose((e.value[0] as Trigger) || "classic")}
        />
      </BaseField>
      {(trigger === "hours" || trigger === "whichever") && (
        <BaseField label={t("industrial.schedule.hours_interval")} error={hours.fieldState.error?.message}>
          <HStack>
            <Input type="number" min={1} step={1} value={hours.field.value ?? ""}
              onChange={(e) => hours.field.onChange(toNumber(e.target.value))} />
            <Text color="gray.500">h</Text>
          </HStack>
        </BaseField>
      )}
      {(trigger === "calendar" || trigger === "whichever") && (
        <BaseField label={t("industrial.schedule.calendar_every")} error={every.fieldState.error?.message}>
          <HStack>
            <Input type="number" min={1} step={1} value={every.field.value ?? ""}
              onChange={(e) => every.field.onChange(toNumber(e.target.value))} />
            <Text color="gray.500" whiteSpace="nowrap">
              {t(`industrial.schedule.unit_names.${UNIT_KEYS[frequency] ?? "months"}`)}
            </Text>
          </HStack>
        </BaseField>
      )}
    </SimpleGrid>
  );
}
