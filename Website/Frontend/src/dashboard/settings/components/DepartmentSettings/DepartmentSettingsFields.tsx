import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Button, Checkbox, Field, HStack, IconButton, Input, Text, VStack } from "@chakra-ui/react";
import { Controller, useFieldArray, type Control, type FieldErrors, type UseFormRegister } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { LuPlus, LuTrash2 } from "react-icons/lu";
import type { DepartmentFormValues } from "./departmentForm";
import { useDepartmentCompanies } from "./useDepartmentCompanies";

interface Props {
  control: Control<DepartmentFormValues>;
  register: UseFormRegister<DepartmentFormValues>;
  errors: FieldErrors<DepartmentFormValues>;
  /** Adding as a super admin: the company has to be picked. */
  askCompany?: boolean;
}

/** Name, company, code, Soft/Hard class, active flag and categories of a department. */
export default function DepartmentSettingsFields({ control, register, errors, askCompany = false }: Props) {
  const { t } = useTranslation(["settings", "validation"]);
  const { fields, append, remove } = useFieldArray({ control, name: "categories" });
  const { companyOptions, loadingCompanies } = useDepartmentCompanies();

  const classOptions = [
    { label: t("departments.form.class_none"), value: "none" },
    { label: t("departments.form.class_hard"), value: "2" },
    { label: t("departments.form.class_soft"), value: "1" },
  ];

  return (
    <VStack align="stretch" gap={4}>
      {askCompany && (
        <Field.Root invalid={!!errors.company_id}>
          <Field.Label>{t("departments.form.company")} *</Field.Label>
          <Controller
            control={control}
            name="company_id"
            rules={{ required: t("departments.form.company_required") }}
            render={({ field }) => (
              <BaseSelect
                autoSelectSingle
                loading={loadingCompanies}
                variant="subtle"
                placeholder={t("departments.form.company_placeholder")}
                options={companyOptions}
                value={field.value ? [field.value] : []}
                onValueChange={(e) => field.onChange(e.value[0] ?? "")}
              />
            )}
          />
          {errors.company_id && <Field.ErrorText>{errors.company_id.message}</Field.ErrorText>}
        </Field.Root>
      )}

      <Field.Root invalid={!!errors.name}>
        <Field.Label>{t("departments.name_en")} *</Field.Label>
        <Input
          variant="subtle"
          placeholder={t("departments.placeholder_en")}
          {...register("name", {
            validate: (value) => value.trim() !== "" || t("validation:required"),
          })}
        />
        {errors.name && <Field.ErrorText>{errors.name.message}</Field.ErrorText>}
      </Field.Root>

      <Field.Root invalid={!!errors.name_ar}>
        <Field.Label>{t("departments.name_ar")} *</Field.Label>
        <Input
          variant="subtle"
          dir="rtl"
          placeholder={t("departments.placeholder_ar")}
          {...register("name_ar", {
            validate: (value) => value.trim() !== "" || t("validation:required"),
          })}
        />
        {errors.name_ar && <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>}
      </Field.Root>

      <HStack gap={3} align="start">
        <Field.Root>
          <Field.Label>{t("departments.form.code")}</Field.Label>
          <Input variant="subtle" placeholder="MNT" maxLength={20} {...register("code")} />
          <Field.HelperText>{t("departments.form.code_hint")}</Field.HelperText>
        </Field.Root>
        <Field.Root>
          <Field.Label>{t("departments.form.class")}</Field.Label>
          <Controller
            control={control}
            name="service_class"
            render={({ field }) => (
              <BaseSelect
                variant="subtle"
                options={classOptions}
                value={[field.value || "none"]}
                onValueChange={(e) => {
                  const picked = e.value[0];
                  field.onChange(picked === "1" || picked === "2" ? picked : "");
                }}
              />
            )}
          />
        </Field.Root>
      </HStack>

      <Controller
        control={control}
        name="active"
        render={({ field }) => (
          <Checkbox.Root checked={field.value} onCheckedChange={(e) => field.onChange(e.checked === true)}>
            <Checkbox.HiddenInput />
            <Checkbox.Control />
            <Checkbox.Label>{t("departments.form.active")}</Checkbox.Label>
          </Checkbox.Root>
        )}
      />

      <VStack align="stretch" gap={2}>
        <Text fontWeight="medium">{t("departments.form.categories")}</Text>
        <Text fontSize="xs" color="fg.muted">
          {t("departments.form.categories_hint")}
        </Text>
        {fields.map((item, index) => {
          const rowErrors = errors.categories?.[index];
          return (
            <VStack key={item.id} align="stretch" gap={1}>
              <HStack gap={2}>
                <Input
                  variant="subtle"
                  aria-invalid={!!rowErrors?.en}
                  placeholder={t("departments.form.category_en")}
                  {...register(`categories.${index}.en` as const, {
                    validate: (value, values) =>
                      value.trim() !== "" ||
                      values.categories[index]?.ar.trim() === "" ||
                      t("departments.form.category_both_names"),
                  })}
                />
                <Input
                  variant="subtle"
                  dir="rtl"
                  aria-invalid={!!rowErrors?.ar}
                  placeholder={t("departments.form.category_ar")}
                  {...register(`categories.${index}.ar` as const, {
                    validate: (value, values) =>
                      value.trim() !== "" ||
                      values.categories[index]?.en.trim() === "" ||
                      t("departments.form.category_both_names"),
                  })}
                />
                <Controller
                  control={control}
                  name={`categories.${index}.active` as const}
                  render={({ field }) => (
                    <Checkbox.Root
                      size="sm"
                      checked={field.value}
                      onCheckedChange={(e) => field.onChange(e.checked === true)}>
                      <Checkbox.HiddenInput />
                      <Checkbox.Control />
                      <Checkbox.Label whiteSpace="nowrap">{t("departments.form.active")}</Checkbox.Label>
                    </Checkbox.Root>
                  )}
                />
                <IconButton
                  aria-label={t("departments.form.remove_category")}
                  variant="ghost"
                  size="sm"
                  onClick={() => remove(index)}>
                  <LuTrash2 />
                </IconButton>
              </HStack>
              {(rowErrors?.en || rowErrors?.ar) && (
                <Text fontSize="xs" color="fg.error">
                  {rowErrors?.en?.message ?? rowErrors?.ar?.message}
                </Text>
              )}
            </VStack>
          );
        })}
        <Button
          variant="outline"
          size="sm"
          alignSelf="start"
          onClick={() => append({ en: "", ar: "", active: true })}>
          <LuPlus /> {t("departments.form.add_category")}
        </Button>
      </VStack>
    </VStack>
  );
}
