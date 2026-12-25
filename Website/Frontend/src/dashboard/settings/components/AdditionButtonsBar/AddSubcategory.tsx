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

export default function AddSubcategory() {
  const { t } = useTranslation(["settings", "validation"]);
  const [isOpen, setIsOpen] = useState(false);
  const { data: categories } = useGetCategories({ level: 1 });
  const lang = i18n.language as "ar" | "en";
  const { mutate, isPending } = useAddCategory(2);

  const categoriesOptions =
    categories?.map((category) => ({
      value: category.id,
      label: category.name[lang],
    })) ?? [];

  const {
    handleSubmit,
    register,
    reset,
    control,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name_en: "",
      name_ar: "",
      category_id: "",
    },
  });

  const onSubmit = (data: {
    name_en: string;
    name_ar: string;
    category_id: string;
  }) => {
    mutate(
      {
        name: { en: data.name_en, ar: data.name_ar },
        parent_id: Number(data.category_id),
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
        {t("settings:actions.add_subcategory")}
      </Button>

      <BaseDialog
        title={t("settings:forms.subcategory.title")}
        description={t("settings:forms.subcategory.description")}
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
                    placeholder={t(
                      "settings:forms.subcategory.select_category",
                    )}
                    options={categoriesOptions}
                    label={
                      t("settings:forms.subcategory.select_category") + " *"
                    }
                    value={field.value ? [field.value] : []}
                    onValueChange={(e) => field.onChange(e.value[0])}
                  />
                  {errors.category_id && (
                    <Field.ErrorText>
                      {errors.category_id.message}
                    </Field.ErrorText>
                  )}
                </Field.Root>
              )}
            />

            <Field.Root invalid={!!errors.name_en}>
              <Field.Label>
                {t("settings:forms.subcategory.name_en")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t("settings:forms.subcategory.placeholder_en")}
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
                {t("settings:forms.subcategory.name_ar")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t("settings:forms.subcategory.placeholder_ar")}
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
