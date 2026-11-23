import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input, Textarea, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { FaPlus } from "react-icons/fa";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";
import { useAddBuilding } from "../../hooks/sitesMutations";

export default function AddBuildungs() {
  const { t } = useTranslation(["sites", "validation", "settings"]);
  const { id: site_id } = useParams();
  const [isOpen, setIsOpen] = useState(false);
  const { mutate, isPending } = useAddBuilding();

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

  const onSubmit = (data: any) => {
    mutate(
      {
        site_id: Number(site_id),
        name: {
          en: data.name_en,
          ar: data.name_ar,
        },
        description: {
          en: data.desc_en,
          ar: data.desc_ar,
        },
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
    <>
      <Button size="xs" onClick={() => setIsOpen(true)}>
        <FaPlus />
        {t("sites:actions.add_building", "Add Building")}
      </Button>

      <BaseDialog
        title={t("sites:forms.building.add_title", "Add Building")}
        description={t("sites:forms.building.add_description", "Create a new building for this site.")}
        open={isOpen}
        onOpenChange={(details) => {
          setIsOpen(details.open);
          if (!details.open) reset();
        }}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack gap="4" align="stretch">
            {/* Name EN */}
            <Field.Root invalid={!!errors.name_en}>
              <Field.Label>
                {t("sites:forms.building.name_en", "Name (EN)")} * <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t("sites:forms.building.placeholder_en", "Building Name in English")}
                {...register("name_en", { required: t("validation:required") })}
              />
              {errors.name_en && <Field.ErrorText>{errors.name_en.message}</Field.ErrorText>}
            </Field.Root>

            {/* Name AR */}
            <Field.Root invalid={!!errors.name_ar}>
              <Field.Label>
                {t("sites:forms.building.name_ar", "Name (AR)")} * <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t("sites:forms.building.placeholder_ar", "اسم المبنى بالعربية")}
                {...register("name_ar", { required: t("validation:required") })}
              />
              {errors.name_ar && <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>}
            </Field.Root>

            {/* Description EN */}
            <Field.Root invalid={!!errors.desc_en}>
              <Field.Label>{t("sites:forms.building.desc_en", "Description (EN)")}</Field.Label>
              <Textarea
                variant="subtle"
                placeholder={t("sites:forms.building.desc_placeholder_en", "English Description")}
                {...register("desc_en")}
              />
            </Field.Root>

            {/* Description AR */}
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
                disabled={isPending}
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
    </>
  );
}
