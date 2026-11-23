import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import type { FloorType } from "../../types/sites.types";
import { useDeleteFloor } from "../../hooks/sitesMutations";

interface DeleteFloorDialogProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  item: FloorType | null;
  onDelete?: () => void;
}

export default function DeleteFloorDialog({
  isOpen,
  setIsOpen,
  item,
  onDelete,
}: DeleteFloorDialogProps) {
  const { t, i18n } = useTranslation(["sites", "validation", "settings"]);
  const { mutate, isPending } = useDeleteFloor(item?.id || 0);
  const lang = i18n.language as "en" | "ar";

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
      title={t("sites:forms.floor.delete_title", {
        defaultValue: "Delete Floor",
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
            name: item?.name[lang],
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
