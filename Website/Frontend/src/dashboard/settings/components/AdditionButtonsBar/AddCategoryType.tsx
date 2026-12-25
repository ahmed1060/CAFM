import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Button, Field, HStack, Input, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useForm, Controller } from "react-hook-form";
import { FaPlus } from "react-icons/fa6";
import { useGetCategories } from "../../hooks/settingsQueries";
import i18n from "@/core/lib/i18n";
import { useAddCategory } from "../../hooks/settingsMutations";
import { useTranslation } from "react-i18next";

export default function AddCategoryType() {
  const { t } = useTranslation(["settings", "validation"]);
  const [isOpen, setIsOpen] = useState(false);
  const lang = i18n.language as "ar" | "en";

  const {
    handleSubmit,
    register,
    reset,
    control,
    watch,
    setValue,
    formState: { errors },
  } = useForm({
    defaultValues: {
      category_id: "",
      subcategory_id: "",
      name_en: "",
      name_ar: "",
    },
  });

  const selectedCategoryId = watch("category_id");

  const { data: categories } = useGetCategories({ level: 1 });
  const { data: subcategories } = useGetCategories({
    level: 2,
    parent_id: selectedCategoryId ? Number(selectedCategoryId) : undefined,
  });

  const { mutate, isPending } = useAddCategory(3);

  const categoriesOptions =
    categories?.map((category) => ({
      value: category.id,
      label: category.name[lang],
    })) ?? [];

  const subcategoriesOptions =
    subcategories?.map((subcategory) => ({
      value: subcategory.id,
      label: subcategory.name[lang],
    })) ?? [];

  const onSubmit = (data: {
    category_id: string;
    subcategory_id: string;
    name_en: string;
    name_ar: string;
  }) => {
    mutate(
      {
        name: { en: data.name_en, ar: data.name_ar },
        parent_id: Number(data.subcategory_id),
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
      <Button size="xs" variant="outline" onClick={() => setIsOpen(true)}>
        <FaPlus />
        {t("settings:actions.add_type")}
      </Button>

      <BaseDialog
        title={t("settings:forms.type.title")}
        description={t("settings:forms.type.description")}
        open={isOpen}
        onOpenChange={(details) => {
          setIsOpen(details.open);
          reset();
        }}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <VStack gap="3">
            <Controller
              control={control}
              name="category_id"
              rules={{ required: t("translation:form.required") }}
              render={({ field }) => (
                <Field.Root invalid={!!errors.category_id} w="full">
                  <BaseSelect
                    autoSelectSingle
                    placeholder={t("settings:forms.type.select_category")}
                    options={categoriesOptions}
                    label={t("settings:forms.type.select_category") + " *"}
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => {
                      field.onChange(e.value[0]);
                      setValue("subcategory_id", ""); // Reset subcategory when category changes
                    }}
                  />
                  {errors.category_id && (
                    <Field.ErrorText>
                      {errors.category_id.message}
                    </Field.ErrorText>
                  )}
                </Field.Root>
              )}
            />

            <Controller
              control={control}
              name="subcategory_id"
              rules={{ required: t("translation:form.required") }}
              render={({ field }) => (
                <Field.Root invalid={!!errors.subcategory_id} w="full">
                  <BaseSelect
                    autoSelectSingle
                    placeholder={t("settings:forms.type.select_subcategory")}
                    options={subcategoriesOptions}
                    label={t("settings:forms.type.select_subcategory") + " *"}
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => field.onChange(e.value[0])}
                    disabled={!selectedCategoryId}
                  />
                  {errors.subcategory_id && (
                    <Field.ErrorText>
                      {errors.subcategory_id.message}
                    </Field.ErrorText>
                  )}
                </Field.Root>
              )}
            />

            <Field.Root invalid={!!errors.name_en}>
              <Field.Label>{t("settings:forms.type.name_en")} *</Field.Label>
              <Input
                variant="subtle"
                placeholder={t("settings:forms.type.placeholder_en")}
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
              <Field.Label>{t("settings:forms.type.name_ar")} *</Field.Label>
              <Input
                variant="subtle"
                placeholder={t("settings:forms.type.placeholder_ar")}
                type="text"
                {...register("name_ar", {
                  required: t("validation:required"),
                })}
              />
              {errors.name_ar && (
                <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
              )}
            </Field.Root>
          </VStack>
          <HStack justifyContent="flex-end" gap={3} mt={5}>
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
              {t("settings:forms.common.add")}
            </Button>
          </HStack>
        </form>
      </BaseDialog>
    </>
  );
}
