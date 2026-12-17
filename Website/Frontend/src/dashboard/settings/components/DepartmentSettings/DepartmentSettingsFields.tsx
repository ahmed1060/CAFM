import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Button, Checkbox, Field, HStack, IconButton, Input, Text, VStack } from "@chakra-ui/react";
import { Controller, useFieldArray, type Control, type FieldErrors, type UseFormRegister } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { LuPlus, LuTrash2 } from "react-icons/lu";
import { useGetSites } from "@/dashboard/sites/hooks/sitesQueries";
import type { DepartmentFormValues } from "./departmentForm";

interface Props {
  control: Control<DepartmentFormValues>;
  register: UseFormRegister<DepartmentFormValues>;
  errors: FieldErrors<DepartmentFormValues>;
}

/** Code, Soft/Hard class, active flag, categories and sites of a department (P1-31, C3). */
export default function DepartmentSettingsFields({ control, register, errors }: Props) {
  const { t, i18n } = useTranslation("settings");
  const { fields, append, remove } = useFieldArray({ control, name: "categories" });
  const { data: sitesData, isLoading: loadingSites } = useGetSites({ per_page: 100 });

  const siteOptions =
    sitesData?.data?.data?.map((site: { id: number; name: Record<string, string> }) => ({
      label: site.name?.[i18n.language] || site.name?.en || String(site.id),
      value: String(site.id),
    })) ?? [];

  const classOptions = [
    { label: t("departments.form.class_hard"), value: "hard" },
    { label: t("departments.form.class_soft"), value: "soft" },
  ];

  return (
    <VStack align="stretch" gap={4} mt={4}>
      <HStack gap={3} align="start">
        <Field.Root invalid={!!errors.code}>
          <Field.Label>{t("departments.form.code")} *</Field.Label>
          <Input
            variant="subtle"
            placeholder="MNT"
            {...register("code", { required: t("departments.form.code_required") })}
          />
          {errors.code && <Field.ErrorText>{errors.code.message}</Field.ErrorText>}
        </Field.Root>
        <Field.Root>
          <Field.Label>{t("departments.form.class")}</Field.Label>
          <Controller
            control={control}
            name="class"
            render={({ field }) => (
              <BaseSelect
                options={classOptions}
                value={field.value ? [field.value] : []}
                onValueChange={(e) => field.onChange(e.value[0] ?? "hard")}
              />
            )}
          />
        </Field.Root>
      </HStack>

      <Controller
        control={control}
        name="is_active"
        render={({ field }) => (
          <Checkbox.Root checked={field.value} onCheckedChange={(e) => field.onChange(e.checked === true)}>
            <Checkbox.HiddenInput />
            <Checkbox.Control />
            <Checkbox.Label>{t("departments.form.active")}</Checkbox.Label>
          </Checkbox.Root>
        )}
      />

      <Field.Root>
        <Field.Label>{t("departments.form.sites")}</Field.Label>
        <Controller
          control={control}
          name="site_ids"
          render={({ field }) => (
            <BaseSelect
              multiple
              loading={loadingSites}
              placeholder={t("departments.form.sites_placeholder")}
              options={siteOptions}
              value={(field.value ?? []).map(String)}
              onValueChange={(e) => field.onChange(e.value.map(Number))}
            />
          )}
        />
      </Field.Root>

      <VStack align="stretch" gap={2}>
        <Text fontWeight="medium">{t("departments.form.categories")}</Text>
        {fields.map((item, index) => (
          <HStack key={item.id} gap={2}>
            <Input variant="subtle" placeholder="English" {...register(`categories.${index}.en` as const)} />
            <Input variant="subtle" placeholder="عربي" dir="rtl" {...register(`categories.${index}.ar` as const)} />
            <IconButton
              aria-label={t("departments.form.remove_category")}
              variant="ghost"
              size="sm"
              onClick={() => remove(index)}>
              <LuTrash2 />
            </IconButton>
          </HStack>
        ))}
        <Button variant="outline" size="sm" alignSelf="start" onClick={() => append({ en: "", ar: "" })}>
          <LuPlus /> {t("departments.form.add_category")}
        </Button>
      </VStack>
    </VStack>
  );
}
