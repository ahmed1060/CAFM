import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import type { BaseAssetCategory } from "../../types/settings.types";
import { useDeleteCategory } from "../../hooks/settingsMutations";
import i18n from "@/core/lib/i18n";
import { useTranslation } from "react-i18next";

interface DeleteCategoryDialogProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  item: BaseAssetCategory | null;
  type: "category" | "subcategory" | "type";
}

export default function DeleteCategoryDialog({
  isOpen,
  setIsOpen,
  item,
  type,
}: DeleteCategoryDialogProps) {
  const { t } = useTranslation(["settings", "validation"]);
  const { mutate, isPending } = useDeleteCategory(item?.id || 0);
  const lang = i18n.language as "ar" | "en";

  const handleDelete = () => {
    if (!item?.id) return;
    mutate(undefined, {
      onSuccess: () => {
        setIsOpen(false);
      },
    });
  };

  return (
    <BaseDialog
      title={t(`settings:forms.${type}.delete_title`, {
        defaultValue: `Delete ${type}`,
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
