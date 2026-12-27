import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input, VStack } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import { useUpdateCategory } from "../../hooks/settingsMutations";
import { useTranslation } from "react-i18next";
import type { BaseAssetCategory } from "../../types/settings.types";

interface EditCategoryDialogProps {
  item: BaseAssetCategory;
  type: "category" | "subcategory" | "type";
  onClose: () => void;
}

/** Mounted when it opens, so the form starts with the row's own names. */
export default function EditCategoryDialog({
  item,
  type,
  onClose,
}: EditCategoryDialogProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const { mutate, isPending } = useUpdateCategory(item.id);

  const {
    handleSubmit,
    register,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name_en: item.name.en,
      name_ar: item.name.ar,
    },
  });

  const onSubmit = (data: { name_en: string; name_ar: string }) => {
    mutate(
      { name: { en: data.name_en, ar: data.name_ar } },
      { onSuccess: onClose },
    );
  };

  return (
    <BaseDialog
      title={t(`settings:forms.${type}.edit_title`, {
        defaultValue: `Edit ${type}`,
      })}
      description={t(`settings:forms.${type}.edit_description`, {
        defaultValue: `Update the details of this ${type}.`,
      })}
      open
      onOpenChange={(details) => !details.open && onClose()}>
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack gap="4" align="stretch">
          <Field.Root invalid={!!errors.name_en}>
            <Field.Label>
              {t(`settings:forms.${type}.name_en`)} *{" "}
              <Field.RequiredIndicator />
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t(`settings:forms.${type}.placeholder_en`)}
              type="text"
              {...register("name_en", {
                required: t("validation:required"),
              })}
            />
            {errors.name_en && (
              <Field.ErrorText>{errors.name_en.message}</Field.ErrorText>
            )}
          </Field.Root>

          <Field.Root invalid={!!errors.name_ar}>
            <Field.Label>
              {t(`settings:forms.${type}.name_ar`)} *{" "}
              <Field.RequiredIndicator />
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t(`settings:forms.${type}.placeholder_ar`)}
              type="text"
              {...register("name_ar", {
                required: t("validation:required"),
              })}
            />
            {errors.name_ar && (
              <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
            )}
          </Field.Root>

          <HStack justifyContent="flex-end" gap={3} mt={4}>
            <Button
              variant="outline"
              size="sm"
              onClick={onClose}
            >
              {t("settings:forms.common.cancel")}
            </Button>
            <Button type="submit" variant="solid" size="sm" loading={isPending}>
              {t("settings:forms.common.save")}
            </Button>
          </HStack>
        </VStack>
      </form>
    </BaseDialog>
  );
}
