import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input, Textarea, VStack } from "@chakra-ui/react";
import { useEffect } from "react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import type { BuildingType } from "@/dashboard/requests/types/requests.types";
import { useUpdateBuilding } from "../../hooks/sitesMutations";

interface EditBuildingDialogProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  item: BuildingType | null;
}

export default function EditBuildingDialog({
  isOpen,
  setIsOpen,
  item,
}: EditBuildingDialogProps) {
  const { t } = useTranslation(["sites", "validation", "settings"]);
  const { mutate, isPending } = useUpdateBuilding(item?.id || 0);

  const {
    handleSubmit,
    register,
    reset,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name_en: "",
      name_ar: "",
      desc_en: "",
      desc_ar: "",
    },
  });

  useEffect(() => {
    if (item && isOpen) {
      reset({
        name_en: item.name.en,
        name_ar: item.name.ar,
        desc_en: item.description.en,
        desc_ar: item.description.ar,
      });
    }
  }, [item, isOpen, reset]);

  const onSubmit = (data: {
    name_en: string;
    name_ar: string;
    desc_en: string;
    desc_ar: string;
  }) => {
    mutate(
      {
        name: { en: data.name_en, ar: data.name_ar },
        description: { en: data.desc_en, ar: data.desc_ar },
      },
      {
        onSuccess: () => {
          setIsOpen(false);
          reset();
        },
      }
    );
  };

  return (
    <BaseDialog
      title={t("sites:forms.building.edit_title", {
        defaultValue: "Edit Building",
      })}
      description={t("sites:forms.building.edit_description", {
        defaultValue: "Update the details of this building.",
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
              {t("sites:forms.building.name_en", "Name (EN)")} *{" "}
              <Field.RequiredIndicator />
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t("sites:forms.building.placeholder_en", "Enter English name")}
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
              {t("sites:forms.building.name_ar", "Name (AR)")} *{" "}
              <Field.RequiredIndicator />
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t("sites:forms.building.placeholder_ar", "Enter Arabic name")}
              type="text"
              {...register("name_ar", {
                required: t("validation:required"),
              })}
            />
            {errors.name_ar && (
              <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
            )}
          </Field.Root>

          <Field.Root invalid={!!errors.desc_en}>
            <Field.Label>{t("sites:forms.building.desc_en", "Description (EN)")}</Field.Label>
            <Textarea
              variant="subtle"
              placeholder={t("sites:forms.building.desc_placeholder_en", "English Description")}
              {...register("desc_en")}
            />
          </Field.Root>

          <Field.Root invalid={!!errors.desc_ar}>
            <Field.Label>{t("sites:forms.building.desc_ar", "Description (AR)")}</Field.Label>
            <Textarea
              variant="subtle"
              placeholder={t("sites:forms.building.desc_placeholder_ar", "الوصف بالعربية")}
              {...register("desc_ar")}
            />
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
