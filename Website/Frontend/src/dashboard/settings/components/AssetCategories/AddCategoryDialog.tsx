import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input, Text, VStack } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { useAddCategory } from "../../hooks/settingsMutations";
import type { CategoryLevel } from "./categoryNodes";

interface AddCategoryDialogProps {
  level: CategoryLevel;
  /** The row it goes under; none for a category. */
  parent?: { id: number; path: string };
  onClose: () => void;
}

const formOf = { 1: "category", 2: "subcategory", 3: "type" } as const;

/** Adds a category, or a sub category or type under the row whose "Add" was pressed. */
export default function AddCategoryDialog({ level, parent, onClose }: AddCategoryDialogProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const { mutate, isPending } = useAddCategory(level);
  const form = formOf[level];
  const {
    handleSubmit,
    register,
    formState: { errors },
  } = useForm({ defaultValues: { name_en: "", name_ar: "" } });

  const required = (value: string) => value.trim() !== "" || t("validation:required");

  return (
    <BaseDialog
      title={t(`settings:forms.${form}.title`)}
      description={t(`settings:forms.${form}.description`)}
      open
      onOpenChange={(details) => !details.open && onClose()}>
      <form
        onSubmit={handleSubmit((data) =>
          mutate(
            {
              name: { en: data.name_en.trim(), ar: data.name_ar.trim() },
              ...(parent ? { parent_id: parent.id } : {}),
            },
            { onSuccess: onClose },
          ),
        )}>
        <VStack gap={4} align="stretch">
          {parent && (
            <Text fontSize="sm" color="fg.muted">
              {t("settings:hierarchy.goes_under", { path: parent.path })}
            </Text>
          )}
          <Field.Root invalid={!!errors.name_en}>
            <Field.Label>{t(`settings:forms.${form}.name_en`)} *</Field.Label>
            <Input
              variant="subtle"
              placeholder={t(`settings:forms.${form}.placeholder_en`)}
              {...register("name_en", { validate: required })}
            />
            {errors.name_en && <Field.ErrorText>{errors.name_en.message}</Field.ErrorText>}
          </Field.Root>
          <Field.Root invalid={!!errors.name_ar}>
            <Field.Label>{t(`settings:forms.${form}.name_ar`)} *</Field.Label>
            <Input
              variant="subtle"
              dir="rtl"
              placeholder={t(`settings:forms.${form}.placeholder_ar`)}
              {...register("name_ar", { validate: required })}
            />
            {errors.name_ar && <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>}
          </Field.Root>
          <HStack justifyContent="flex-end" gap={3} mt={2}>
            <Button type="button" variant="outline" size="sm" onClick={onClose} disabled={isPending}>
              {t("settings:forms.common.cancel")}
            </Button>
            <Button type="submit" size="sm" loading={isPending}>
              {t("settings:forms.common.add")}
            </Button>
          </HStack>
        </VStack>
      </form>
    </BaseDialog>
  );
}
