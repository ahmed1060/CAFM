import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { Box, GridItem, Input, SimpleGrid, Textarea } from "@chakra-ui/react";
import { Controller, useFormContext, useFormState } from "react-hook-form";
import { useTranslation } from "react-i18next";
import type { ChecklistFormValues } from "@/dashboard/ppms/types/ppms.types";

export default function BasicInfoSection() {
  const { t } = useTranslation("ppms");

  const { control } = useFormContext<ChecklistFormValues>();
  const { errors } = useFormState<ChecklistFormValues>();

  return (
    <BaseCard title={t("form.basic_info")}>
      <SimpleGrid columns={{ base: 1, md: 2 }} gap={4} pt="4">
        {/* Name En */}
        <Controller
          control={control}
          name="name.en"
          rules={{ required: t("form.errors.name_required") }}
          render={({ field }) => (
            <BaseField
              label={t("form.name_en")}
              error={errors.name?.en?.message}
            >
              <Input
                {...field}
                value={field.value || ""}
                placeholder={t("form.name_placeholder_en", {
                  defaultValue: "Enter name",
                })}
              />
            </BaseField>
          )}
        />

        {/* Name Ar */}
        <Controller
          control={control}
          name="name.ar"
          rules={{ required: t("form.errors.name_required") }}
          render={({ field }) => (
            <BaseField
              label={t("form.name_ar")}
              error={errors.name?.ar?.message}
            >
              <Input
                {...field}
                value={field.value || ""}
                dir="rtl"
                placeholder={t("form.name_placeholder_ar", {
                  defaultValue: "أدخل الاسم",
                })}
              />
            </BaseField>
          )}
        />

        <Box gridColumn={{ base: "auto", md: "span 2" }}>
          {/* Description */}
          <Controller
            control={control}
            name="description"
            render={({ field }) => (
              <BaseField
                label={t("form.description")}
                error={errors.description?.message}
              >
                <Textarea
                  {...field}
                  value={field.value || ""}
                  placeholder={t("form.description_placeholder")}
                />
              </BaseField>
            )}
          />
        </Box>
        {/* Estimated Duration */}
        <GridItem colSpan={{ base: 1, md: 1 }}>
          <Controller
            control={control}
            name="duration"
            rules={{
              required: t("form.errors.duration_required"),
              min: { value: 1, message: t("form.errors.duration_min") },
            }}
            render={({ field }) => (
              <BaseField
                label={t("form.estimated_duration")}
                error={errors.duration?.message}
              >
                <Input
                  {...field}
                  value={field.value ?? ""}
                  type="number"
                  placeholder={t("form.duration_placeholder", {
                    defaultValue: "Enter estimated duration (hours)",
                  })}
                  onChange={(e) =>
                    field.onChange(
                      e.target.value === "" ? "" : Number(e.target.value),
                    )
                  }
                />
              </BaseField>
            )}
          />
        </GridItem>
      </SimpleGrid>
    </BaseCard>
  );
}
