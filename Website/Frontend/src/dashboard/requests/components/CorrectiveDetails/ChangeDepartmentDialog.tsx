import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import type { CorrectiveRequestType } from "../../types/requests.types";
import { localizedName, useGetDepartmentOptions } from "../../hooks/departmentOptionsQuery";
import { useChangeRequestDepartment } from "../../hooks/requestsMutations";

interface ChangeDepartmentDialogProps {
  request: CorrectiveRequestType;
  onClose: () => void;
}

/** CC-25: a request that waits for a technician can go to another department of its site. */
export function ChangeDepartmentDialog({ request, onClose }: ChangeDepartmentDialogProps) {
  const { t, i18n } = useTranslation("requests");
  const [departmentId, setDepartmentId] = useState<number | null>(null);
  const [categoryId, setCategoryId] = useState<number | null>(null);

  const { data: departments, isLoading } = useGetDepartmentOptions(request.site_id);
  const { mutate: changeDepartment, isPending } = useChangeRequestDepartment();

  const others = departments?.filter((dep) => dep.id !== request.department?.id) ?? [];
  const categories = others.find((dep) => dep.id === departmentId)?.categories ?? [];
  const isReady = departmentId !== null && (categories.length === 0 || categoryId !== null);

  const submit = () => {
    if (departmentId === null || !isReady) return;
    changeDepartment({
      requestId: request.id,
      department_id: departmentId,
      department_category_id: categoryId,
    });
  };

  return (
    <BaseDialog
      open
      size="sm"
      title={t("corrective.details.change_department.title")}
      description={t("corrective.details.change_department.description")}
      onOpenChange={onClose}>
      <VStack align="stretch" gap={4}>
        <BaseField label={t("corrective.create.form.department")} required>
          <BaseSelect
            autoSelectSingle
            loading={isLoading}
            placeholder={t("corrective.create.form.placeholders.select_department")}
            options={others.map((dep) => ({
              label: localizedName(dep.name, i18n.language),
              value: String(dep.id),
            }))}
            value={departmentId ? [String(departmentId)] : []}
            onValueChange={(e) => {
              setDepartmentId(e.value[0] ? Number(e.value[0]) : null);
              setCategoryId(null);
            }}
          />
        </BaseField>
        {categories.length > 0 && (
          <BaseField label={t("corrective.create.form.category")} required>
            <BaseSelect
              autoSelectSingle
              placeholder={t("corrective.create.form.placeholders.select_category")}
              options={categories.map((category) => ({
                label: localizedName(category.name, i18n.language),
                value: String(category.id),
              }))}
              value={categoryId ? [String(categoryId)] : []}
              onValueChange={(e) => setCategoryId(e.value[0] ? Number(e.value[0]) : null)}
            />
          </BaseField>
        )}
        {!isLoading && others.length === 0 && (
          <Text fontSize="sm" color="fg.muted">
            {t("corrective.details.change_department.none")}
          </Text>
        )}
        <HStack justify="flex-end">
          <Button variant="outline" onClick={onClose} disabled={isPending}>
            {t("corrective.details.change_department.cancel")}
          </Button>
          <Button colorPalette="brand" onClick={submit} loading={isPending} disabled={!isReady}>
            {t("corrective.details.change_department.submit")}
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
