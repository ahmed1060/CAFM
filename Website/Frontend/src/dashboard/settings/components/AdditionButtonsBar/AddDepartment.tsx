import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack } from "@chakra-ui/react";
import { useState } from "react";
import { useForm } from "react-hook-form";
import { FaPlus } from "react-icons/fa6";
import { useTranslation } from "react-i18next";
import { useSaveDepartment } from "../../hooks/settingsMutations";
import DepartmentSettingsFields from "../DepartmentSettings/DepartmentSettingsFields";
import {
  departmentFormValues,
  departmentPayload,
  type DepartmentFormValues,
} from "../DepartmentSettings/departmentForm";
import { useDepartmentCompanies } from "../DepartmentSettings/useDepartmentCompanies";

export default function AddDepartment() {
  const { t } = useTranslation("settings");
  const [isOpen, setIsOpen] = useState(false);
  const { mutate, isPending } = useSaveDepartment();
  const { isSuperAdmin } = useDepartmentCompanies();

  const {
    handleSubmit,
    register,
    reset,
    control,
    formState: { errors },
  } = useForm<DepartmentFormValues>({
    defaultValues: departmentFormValues(),
  });

  const close = () => {
    setIsOpen(false);
    reset(departmentFormValues());
  };

  const onSubmit = (data: DepartmentFormValues) => {
    mutate(
      {
        payload: departmentPayload(data, { withCompany: isSuperAdmin }),
        originalCategories: [],
        categories: data.categories,
      },
      { onSuccess: close },
    );
  };

  return (
    <>
      <Button size="xs" variant="outline" onClick={() => setIsOpen(true)} disabled={isPending}>
        <FaPlus />
        {t("actions.add_department")}
      </Button>

      <BaseDialog
        title={t("actions.add_department")}
        description={t("departments.add_description")}
        open={isOpen}
        onOpenChange={(details) => (details.open ? setIsOpen(true) : close())}>
        <form onSubmit={handleSubmit(onSubmit)}>
          <DepartmentSettingsFields
            control={control}
            register={register}
            errors={errors}
            askCompany={isSuperAdmin}
          />

          <HStack justifyContent="flex-end" gap={3} mt={6}>
            <Button variant="outline" size="sm" onClick={close} disabled={isPending}>
              {t("forms.common.cancel")}
            </Button>
            <Button type="submit" variant="solid" size="sm" loading={isPending} disabled={isPending}>
              {t("forms.common.add")}
            </Button>
          </HStack>
        </form>
      </BaseDialog>
    </>
  );
}
