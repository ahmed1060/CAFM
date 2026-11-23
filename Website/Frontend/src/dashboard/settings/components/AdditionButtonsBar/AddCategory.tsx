import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Box, Button, Field, HStack, Input } from "@chakra-ui/react";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { FaPlus } from "react-icons/fa6";
import { useAddCategory } from "../../hooks/settingsMutations";
import { useTranslation } from "react-i18next";

export default function AddCategory() {
  const { t } = useTranslation(["settings", "validation"]);
  const [isOpen, setIsOpen] = useState(false);
  const { mutate, isPending } = useAddCategory(1);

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
    <>
      <Button size="xs" onClick={() => setIsOpen(true)}>
        <FaPlus />
        {t("settings:actions.add_category")}
      </Button>

      <BaseDialog
        title={t("settings:forms.category.title")}
        description={t("settings:forms.category.description")}
        open={isOpen}
        onOpenChange={(details) => {
          setIsOpen(details.open);
          reset();
        }}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <Box spaceY="3">
            <Field.Root invalid={!!errors.name_en}>
              <Field.Label>
                {t("settings:forms.category.name_en")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t("settings:forms.category.placeholder_en")}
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
                {t("settings:forms.category.name_ar")} *{" "}
                <Field.RequiredIndicator />
              </Field.Label>
              <Input
                variant="subtle"
                placeholder={t("settings:forms.category.placeholder_ar")}
                type="text"
                {...register("name_ar", {
                  required: t("validation:required"),
                })}
              />
              {errors.name_ar && (
                <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
              )}
            </Field.Root>
          </Box>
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
