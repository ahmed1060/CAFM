import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { Button, HStack, Text } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import type { DepartmentCategoryType, DepartmentsTypes } from "@/dashboard/users/types/users.types";
import { useGetDepartmentCategories } from "@/dashboard/users/hooks/departmentsQueries";
import { useSaveDepartment } from "../../hooks/settingsMutations";
import DepartmentSettingsFields from "../DepartmentSettings/DepartmentSettingsFields";
import {
  departmentFormValues,
  departmentPayload,
  type DepartmentFormValues,
} from "../DepartmentSettings/departmentForm";
import { useDepartmentCompanies } from "../DepartmentSettings/useDepartmentCompanies";

interface EditDepartmentProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  department: DepartmentsTypes | null;
}

export default function EditDepartment({ isOpen, setIsOpen, department }: EditDepartmentProps) {
  const { t } = useTranslation("settings");
  // Categories come from their own endpoint: the list doesn't carry them, and inactive ones count.
  const { data: categories, isLoading } = useGetDepartmentCategories(department?.id, { enabled: isOpen });

  return (
    <BaseDialog
      title={t("departments.edit_title")}
      description={t("departments.edit_description")}
      open={isOpen}
      onOpenChange={(details) => setIsOpen(details.open)}>
      {!department ? null : isLoading || !categories ? (
        <BaseLoader minH="200px" w="full" />
      ) : (
        // Keyed so the form starts fresh for each department and each load of its categories.
        <EditDepartmentForm
          key={`${department.id}:${categories.map((category) => category.id).join(",")}`}
          department={department}
          categories={categories}
          onDone={() => setIsOpen(false)}
          cancelLabel={t("forms.common.cancel")}
          saveLabel={t("departments.save")}
        />
      )}
    </BaseDialog>
  );
}

function EditDepartmentForm({
  department,
  categories,
  onDone,
  cancelLabel,
  saveLabel,
}: {
  department: DepartmentsTypes;
  categories: DepartmentCategoryType[];
  onDone: () => void;
  cancelLabel: string;
  saveLabel: string;
}) {
  const { t } = useTranslation("settings");
  const { mutate, isPending } = useSaveDepartment();
  const { isSuperAdmin, companyName } = useDepartmentCompanies();

  const {
    handleSubmit,
    register,
    control,
    formState: { errors },
  } = useForm<DepartmentFormValues>({
    defaultValues: departmentFormValues(department, categories),
  });

  const onSubmit = (data: DepartmentFormValues) => {
    mutate(
      {
        id: department.id,
        payload: departmentPayload(data),
        originalCategories: categories,
        categories: data.categories,
      },
      { onSuccess: onDone },
    );
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)}>
      {isSuperAdmin && department.company_id != null && (
        <Text fontSize="sm" color="fg.muted" mb={3}>
          {t("departments.form.company")}: {companyName(department.company_id) ?? `#${department.company_id}`}
        </Text>
      )}
      <DepartmentSettingsFields control={control} register={register} errors={errors} />
      <HStack justifyContent="flex-end" gap={3} mt={5}>
        <Button variant="outline" size="sm" onClick={onDone} disabled={isPending}>
          {cancelLabel}
        </Button>
        <Button type="submit" variant="solid" size="sm" loading={isPending} disabled={isPending}>
          {saveLabel}
        </Button>
      </HStack>
    </form>
  );
}
