import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import {
  Button,
  Field,
  HStack,
  Input,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { useState, useEffect } from "react";
import { Controller, useForm, useWatch } from "react-hook-form";
import { FaPlus } from "react-icons/fa";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";
import { useAddUnit } from "../../hooks/sitesMutations";
import {
  useGetBuildings,
  useGetFloors,
} from "@/dashboard/requests/hooks/requestsQueries";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import i18n from "@/core/lib/i18n";

export default function AddUnits() {
  const { t } = useTranslation(["sites", "validation", "settings"]);
  const { id: site_id } = useParams();
  const [isOpen, setIsOpen] = useState(false);
  const { mutate, isPending } = useAddUnit();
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
    setValue,
    formState: { errors },
  } = useForm({
    defaultValues: {
      building_id: "",
      floor_id: "",
      name_en: "",
      name_ar: "",
      desc_en: "",
      desc_ar: "",
    },
  });

  const selectedBuildingId = useWatch({ control, name: "building_id" });

  // Clear floor selection if building changes
  useEffect(() => {
    setValue("floor_id", "");
  }, [selectedBuildingId, setValue]);

  const { data: floorsResponse, isLoading: loadingFloors } =
    useGetFloors(selectedBuildingId);

  const floorOptions = [
    {
      label: t("forms.unit.no_floor"),
      value: "",
    },
    ...((floorsResponse?.data?.data as any[])?.map((f) => ({
      label: f.name[lang] || f.name.en,
      value: f.id.toString(),
    })) || []),
  ];

  const onSubmit = (data: any) => {
    mutate(
      {
        building_id: data.building_id,
        ...(data.floor_id && { floor_id: data.floor_id }),
        site_id: site_id,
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

  const disableAddUnit =
    loadingBuildings || loadingFloors || buildingOptions.length === 0;

  return (
    <>
      <Button
        size="xs"
        onClick={() => setIsOpen(true)}
        variant="outline"
        fontWeight="bold"
        disabled={disableAddUnit}
      >
        <FaPlus />
        {t("sites:actions.add_unit", "Add Unit")}
      </Button>

      <BaseDialog
        title={t("sites:forms.unit.add_title", "Add Unit")}
        description={t(
          "sites:forms.unit.add_description",
          "Add a new unit to a specific floor.",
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

            {/* Floor Selection */}
            <Field.Root invalid={!!errors.floor_id}>
              <Field.Label>
                {t("sites:forms.unit.select_floor", "Select Floor")}
              </Field.Label>
              <Controller
                name="floor_id"
                control={control}
                // rules={{ required: t("validation:required") }}
                render={({ field }) => (
                  <BaseSelect
                    options={floorOptions}
                    placeholder={t(
                      "sites:forms.unit.placeholder_floor",
                      "Choose a floor",
                    )}
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => field.onChange(e.value[0])}
                    loading={loadingFloors}
                    disabled={!selectedBuildingId}
                  />
                )}
              />
              {errors.floor_id && (
                <Field.ErrorText>{errors.floor_id.message}</Field.ErrorText>
              )}
            </Field.Root>

            {/* Name EN */}
            <Field.Root invalid={!!errors.name_en}>
              <Field.Label>
                {t("sites:forms.unit.name_en", "Unit Name (EN)")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t(
                  "sites:forms.unit.placeholder_en",
                  "Unit Name in English",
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
                {t("sites:forms.unit.name_ar", "Unit Name (AR)")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t(
                  "sites:forms.unit.placeholder_ar",
                  "اسم الوحدة بالعربية",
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
                {t("sites:forms.unit.desc_en", "Description (EN)")}
              </Field.Label>
              <Textarea
                variant="subtle"
                placeholder={t(
                  "sites:forms.unit.desc_placeholder_en",
                  "English Description",
                )}
                {...register("desc_en")}
              />
            </Field.Root>

            {/* Description AR */}
            <Field.Root invalid={!!errors.desc_ar}>
              <Field.Label>
                {t("sites:forms.unit.desc_ar", "Description (AR)")}
              </Field.Label>
              <Textarea
                variant="subtle"
                placeholder={t(
                  "sites:forms.unit.desc_placeholder_ar",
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
