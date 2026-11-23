import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, Field, HStack, Input } from "@chakra-ui/react";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { FaPlus } from "react-icons/fa6";
import { useTranslation } from "react-i18next";
import { useAddDepartment } from "../../hooks/settingsMutations";

export default function AddDepartment() {
  const { t } = useTranslation(["settings", "validation"]);
  const [isOpen, setIsOpen] = useState(false);
  const { mutate, isPending } = useAddDepartment();

  const {
    handleSubmit,
    register,
    reset,
    formState: { errors },
  } = useForm({
    defaultValues: {
      name: "",
      name_ar: "",
    },
  });

  const onSubmit = (data: { name: string; name_ar: string }) => {
    const payload = {
      name: {
        en: data.name,
        ar: data.name_ar,
      },
    };

    mutate(payload, {
      onSuccess: () => {
        setIsOpen(false);
        reset();
      },
    });
  };

  return (
    <>
      <Button
        size="xs"
        variant="outline"
        onClick={() => setIsOpen(true)}
        disabled={isPending}
      >
        <FaPlus />
        {t("actions.add_department")}
      </Button>

      <BaseDialog
        title={t("actions.add_department")}
        description={t("header.description")}
        open={isOpen}
        onOpenChange={(details) => {
          setIsOpen(details.open);
          reset();
        }}
      >
        <form onSubmit={handleSubmit(onSubmit)}>
          <Field.Root invalid={!!errors.name}>
            <Field.Label>
              {t("departments.name_en", {
                defaultValue: "Department Name English",
              })}{" "}
              *
            </Field.Label>
            <Input
              variant="subtle"
              placeholder={t("settings:departments.placeholder_en")}
              type="text"
              {...register("name", {
                required: t("validation:required"),
              })}
            />
            {errors.name && (
              <Field.ErrorText>{errors.name.message}</Field.ErrorText>
            )}
          </Field.Root>

          <Field.Root invalid={!!errors.name_ar} mt={4}>
            <Field.Label>{t("settings:departments.name_ar")} *</Field.Label>
            <Input
              variant="subtle"
              placeholder={t("settings:departments.placeholder_ar")}
              type="text"
              {...register("name_ar", {
                required: t("validation:required"),
              })}
            />
            {errors.name_ar && (
              <Field.ErrorText>{errors.name_ar.message}</Field.ErrorText>
            )}
          </Field.Root>

          <HStack justifyContent="flex-end" gap={3} mt={6}>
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
              disabled={isPending}
            >
              {t("settings:forms.common.add")}
            </Button>
          </HStack>
        </form>
      </BaseDialog>
    </>
  );
}
