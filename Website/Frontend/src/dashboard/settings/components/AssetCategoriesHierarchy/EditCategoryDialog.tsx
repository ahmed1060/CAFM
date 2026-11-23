import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input, VStack } from "@chakra-ui/react";
import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { useUpdateCategory } from "../../hooks/settingsMutations";
import { useTranslation } from "react-i18next";
import type { BaseAssetCategory } from "../../types/settings.types";

interface EditCategoryDialogProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  item: BaseAssetCategory | null;
  type: "category" | "subcategory" | "type";
}

export default function EditCategoryDialog({
  isOpen,
  setIsOpen,
  item,
  type,
}: EditCategoryDialogProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const { mutate, isPending } = useUpdateCategory(item?.id || 0);

  const {
    handleSubmit,
    register,
    reset,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name_en: "",
      name_ar: "",
    },
  });

  useEffect(() => {
    if (item && isOpen) {
      reset({
        name_en: item.name.en,
        name_ar: item.name.ar,
      });
    }
  }, [item, isOpen, reset]);

  const onSubmit = (data: { name_en: string; name_ar: string }) => {
    mutate(
      { name: { en: data.name_en, ar: data.name_ar } },
      {
        onSuccess: () => {
          setIsOpen(false);
          reset();
        },
      },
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
      open={isOpen}
      onOpenChange={(details) => {
        setIsOpen(details.open);
        if (!details.open) reset();
      }}
    >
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
              onClick={() => {
                setIsOpen(false);
                reset();
              }}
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
