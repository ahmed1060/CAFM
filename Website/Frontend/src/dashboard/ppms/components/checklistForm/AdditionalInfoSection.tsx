import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelector from "@/core/components/ui/form/BaseSelector";
import type { ChecklistFormValues } from "@/dashboard/ppms/types/ppms.types";
import { Textarea } from "@chakra-ui/react";
import { Controller, useFormContext, useFormState } from "react-hook-form";
import { useTranslation } from "react-i18next";

export default function AdditionalInfoSection() {
  const { t } = useTranslation("ppms");

  const COMMON_TOOLS = [
    t("common_tools.multimeter"),
    t("common_tools.wrench_set"),
    t("common_tools.screwdriver_set"),
    t("common_tools.pressure_gauge"),
    t("common_tools.thermometer"),
    t("common_tools.torque_wrench"),
    t("common_tools.cable_tester"),
    t("common_tools.hydraulic_jack"),
  ];

  const { control } = useFormContext<ChecklistFormValues>();
  const { errors } = useFormState({ control });

  return (
    <BaseCard title={t("additional_info.title")}>
      <Controller
        control={control}
        name="required_tools"
        render={({ field }) => (
          <BaseSelector
            title={t("additional_info.required_tools")}
            description={t("additional_info.tools_description")}
            commonOptions={COMMON_TOOLS}
            addCustomLabel={t("additional_info.add_custom_tool")}
            selectedLabel={t("additional_info.selected_tools")}
            placeholder={t("additional_info.tool_placeholder")}
            colorPalette="orange"
            value={field.value}
            onChange={field.onChange}
          />
        )}
      />

      <Controller
        control={control}
        name="safety_notes"
        render={({ field }) => (
          <BaseField
            label={t("additional_info.safety_notes")}
            mt="4"
            error={errors.safety_notes?.message}>
            <Textarea
              placeholder={t("additional_info.safety_notes_placeholder")}
              rows={4}
              {...field}
            />
          </BaseField>
        )}
      />
    </BaseCard>
  );
}
