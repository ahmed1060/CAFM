import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";
import { useDeleteDepartment } from "../../hooks/settingsMutations";

interface DeleteDepartmentProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  department: DepartmentsTypes | null;
}

export default function DeleteDepartment({
  isOpen,
  setIsOpen,
  department,
}: DeleteDepartmentProps) {
  const { t, i18n } = useTranslation("settings");
  const { mutate, isPending } = useDeleteDepartment(department?.id || "");

  const handleDelete = () => {
    if (!department?.id) return;
    mutate(undefined, {
      onSuccess: () => {
        setIsOpen(false);
      },
    });
  };

  return (
    <BaseDialog
      title={t("departments.delete_title")}
      description={t("forms.common.delete_description")}
      open={isOpen}
      onOpenChange={(details) => setIsOpen(details.open)}
    >
      <VStack align="stretch" gap={4}>
        <Text fontSize="sm">
          {t("forms.common.delete_confirmation", {
            name: department?.name[i18n.language as "ar" | "en"] || department?.name.en,
          })}
        </Text>
        <HStack justifyContent="flex-end" gap={3}>
          <Button
            variant="outline"
            size="sm"
            onClick={() => setIsOpen(false)}
            disabled={isPending}
          >
            {t("forms.common.cancel")}
          </Button>
          <Button
            colorPalette="red"
            variant="solid"
            size="sm"
            onClick={handleDelete}
            loading={isPending}
            disabled={isPending}
          >
            {t("forms.common.delete")}
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
