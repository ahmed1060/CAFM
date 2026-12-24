import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import {
  Button,
  Field,
  HStack,
  Input,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { useState } from "react";
import { Controller, useForm } from "react-hook-form";
import { FaPlus } from "react-icons/fa";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";
import { useAddFloor } from "../../hooks/sitesMutations";
import { useGetBuildings } from "@/dashboard/requests/hooks/requestsQueries";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import i18n from "@/core/lib/i18n";

export default function AddFloors() {
  const { t } = useTranslation(["sites", "validation", "settings"]);
  const { id: site_id } = useParams();
  const [isOpen, setIsOpen] = useState(false);
  const { mutate, isPending } = useAddFloor();
  const lang = i18n.language as "ar" | "en";

  const { data: buildingsResponse, isLoading: loadingBuildings } =
    useGetBuildings({
      site_id: site_id,
    });

  const buildingOptions =
    (buildingsResponse?.data?.data as any[])?.map((b) => ({
      label: b.name[lang] || b.name.en,
      value: b.id.toString(),
    })) || [];

  const {
    handleSubmit,
    register,
    control,
    reset,
    formState: { errors },
  } = useForm({
    defaultValues: {
      building_id: "",
      name_en: "",
      name_ar: "",
      desc_en: "",
      desc_ar: "",
    },
  });

  const onSubmit = (data: any) => {
    mutate(
      {
        building_id: data.building_id,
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
      },
    );
  };

  return (
    <>
      <Button
        size="xs"
        onClick={() => setIsOpen(true)}
        variant="outline"
        fontWeight="bold"
        disabled={buildingOptions.length === 0 || loadingBuildings}
      >
        <FaPlus />
        {t("sites:actions.add_floor", "Add Floor")}
      </Button>

      <BaseDialog
        title={t("sites:forms.floor.add_title", "Add Floor")}
        description={t(
          "sites:forms.floor.add_description",
          "Add a new floor to a specific building.",
        )}
        open={isOpen}
        onOpenChange={(details) => {
          setIsOpen(details.open);
          if (!details.open) reset();
        }}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack gap="4" align="stretch">
            {/* Building Selection */}
            <Field.Root invalid={!!errors.building_id}>
              <Field.Label>
                {t("sites:forms.floor.select_building", "Select Building")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Controller
                name="building_id"
                control={control}
                rules={{ required: t("validation:required") }}
                render={({ field }) => (
                  <BaseSelect
                    autoSelectSingle
                    options={buildingOptions}
                    placeholder={t(
                      "sites:forms.floor.placeholder_building",
                      "Choose a building",
                    )}
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => field.onChange(e.value[0])}
                    loading={loadingBuildings}
                  />
                )}
              />
              {errors.building_id && (
                <Field.ErrorText>{errors.building_id.message}</Field.ErrorText>
              )}
            </Field.Root>

            {/* Name EN */}
            <Field.Root invalid={!!errors.name_en}>
              <Field.Label>
                {t("sites:forms.floor.name_en", "Floor Name (EN)")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t(
                  "sites:forms.floor.placeholder_en",
                  "Floor Name in English",
                )}
                {...register("name_en", { required: t("validation:required") })}
              />
              {errors.name_en && (
                <Field.ErrorText>{errors.name_en.message}</Field.ErrorText>
              )}
            </Field.Root>

            {/* Name AR */}
            <Field.Root invalid={!!errors.name_ar}>
              <Field.Label>
                {t("sites:forms.floor.name_ar", "Floor Name (AR)")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t(
                  "sites:forms.floor.placeholder_ar",
                  "اسم الطابق بالعربية",
                )}
                {...register("name_ar", { required: t("validation:required") })}
              />
              {errors.name_ar && (
                <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
              )}
            </Field.Root>

            {/* Description EN */}
            <Field.Root invalid={!!errors.desc_en}>
              <Field.Label>
                {t("sites:forms.floor.desc_en", "Description (EN)")}
              </Field.Label>
              <Textarea
                variant="subtle"
                placeholder={t(
                  "sites:forms.floor.desc_placeholder_en",
                  "English Description",
                )}
                {...register("desc_en")}
              />
            </Field.Root>

            {/* Description AR */}
            <Field.Root invalid={!!errors.desc_ar}>
              <Field.Label>
                {t("sites:forms.floor.desc_ar", "Description (AR)")}
              </Field.Label>
              <Textarea
                variant="subtle"
                placeholder={t(
                  "sites:forms.floor.desc_placeholder_ar",
                  "الوصف بالعربية",
                )}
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
              <Button
                type="submit"
                variant="solid"
                size="sm"
                loading={isPending}
              >
                {t("settings:forms.common.save")}
              </Button>
            </HStack>
          </VStack>
        </form>
      </BaseDialog>
    </>
  );
}
