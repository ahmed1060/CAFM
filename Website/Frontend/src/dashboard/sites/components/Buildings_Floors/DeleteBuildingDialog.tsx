import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import type { BuildingType } from "@/dashboard/requests/types/requests.types";
import i18n from "@/core/lib/i18n";
import { useTranslation } from "react-i18next";
import { useDeleteBuilding } from "../../hooks/sitesMutations";

interface DeleteBuildingDialogProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  item: BuildingType | null;
  onDelete?: () => void;
}

export default function DeleteBuildingDialog({
  isOpen,
  setIsOpen,
  item,
  onDelete,
}: DeleteBuildingDialogProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const { mutate, isPending } = useDeleteBuilding(item?.id || 0);
  const lang = i18n.language as "ar" | "en";

  const handleDelete = () => {
    if (!item?.id) return;
    onDelete?.();
    mutate(undefined, {
      onSuccess: () => {
        setIsOpen(false);
      },
    });
  };

  return (
    <BaseDialog
      title={t("sites:forms.building.delete_title", {
        defaultValue: "Delete Building",
      })}
      description={t("settings:forms.common.delete_description", {
        defaultValue: "This action cannot be undone.",
      })}
      open={isOpen}
      onOpenChange={(details) => setIsOpen(details.open)}
    >
      <VStack align="stretch" gap={4}>
        <Text fontSize="sm">
          {t("settings:forms.common.delete_confirmation", {
            defaultValue: "Are you sure you want to delete this item?",
            name: item?.name[lang] || item?.name.en,
          })}
        </Text>
        <HStack justifyContent="flex-end" gap={3}>
          <Button
            variant="outline"
            size="sm"
            onClick={() => setIsOpen(false)}
            disabled={isPending}
          >
            {t("settings:forms.common.cancel")}
          </Button>
          <Button
            colorPalette="red"
            variant="solid"
            size="sm"
            onClick={handleDelete}
            loading={isPending}
            disabled={isPending}
          >
            {t("settings:forms.common.delete", { defaultValue: "Delete" })}
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
