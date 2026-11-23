import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useDeleteTaskGroup } from "../../hooks/taskGroupsMutations";
import type { ChecklistTaskGroup } from "../../types/taskGroups.types";

interface DeleteTaskGroupProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  group: ChecklistTaskGroup | null;
}

export default function DeleteTaskGroup({
  isOpen,
  setIsOpen,
  group,
}: DeleteTaskGroupProps) {
  const { t, i18n } = useTranslation(["settings"]);
  const { mutate, isPending } = useDeleteTaskGroup(group?.id || "");
  const currentLang = i18n.language as "en" | "ar";

  const groupName =
    group?.name?.[currentLang] || group?.name?.en || group?.name?.ar || "";

  const handleDelete = () => {
    if (!group?.id) return;
    mutate(undefined, {
      onSuccess: () => {
        setIsOpen(false);
      },
    });
  };

  return (
    <BaseDialog
      title={t("settings:task_groups.delete_title", {
        defaultValue: "Delete Task Group",
      })}
      description={t("settings:forms.common.delete_description", {
        defaultValue: "This action cannot be undone.",
      })}
      open={isOpen}
      onOpenChange={(details) => setIsOpen(details.open)}
    >
      <VStack align="stretch" gap={4}>
        <Text fontSize="sm">
          {t("settings:task_groups.delete_confirmation", {
            name: groupName,
            defaultValue: `Are you sure you want to delete "${groupName}"? Tasks in this group will not be deleted, but will have their group unassigned.`,
          })}
        </Text>
        <HStack justifyContent="flex-end" gap={3}>
          <Button
            variant="outline"
            size="sm"
            onClick={() => setIsOpen(false)}
            disabled={isPending}
          >
            {t("settings:forms.common.cancel", { defaultValue: "Cancel" })}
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
