import { useTranslation } from "react-i18next";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import { useDeleteSiteSLA } from "../../hooks/sitesMutations";
import type { SLAType } from "../../types/slas.types";
import { slaPriorityOptions } from "../../utils/sites.constants";

interface DeleteSLADialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  sla: SLAType | null;
}

export default function DeleteSLADialog({
  open,
  onOpenChange,
  sla,
}: DeleteSLADialogProps) {
  const { t } = useTranslation("sites");
  const { mutate, isPending } = useDeleteSiteSLA();

  const handleDelete = () => {
    if (!sla?.id) return;
    mutate(sla.id, {
      onSuccess: () => {
        onOpenChange(false);
      },
    });
  };

  const priorityLabel = slaPriorityOptions.find(
    (opt) => String(opt.value) === String(sla?.priority),
  )?.label;

  return (
    <BaseDialog
      title={t("overview.delete_sla_title")}
      description={t("translation:form.cannot_undo")}
      open={open}
      onOpenChange={(details) => onOpenChange(details.open)}
    >
      <VStack align="stretch" gap="4">
        <Text fontSize="sm">
          {t("translation:form.confirm_delete", { name: priorityLabel })}
        </Text>
        <HStack justifyContent="flex-end" gap="3">
          <Button
            variant="outline"
            size="sm"
            onClick={() => onOpenChange(false)}
            disabled={isPending}
          >
            {t("translation:actions.cancel")}
          </Button>
          <Button
            colorPalette="red"
            variant="solid"
            size="sm"
            onClick={handleDelete}
            loading={isPending}
          >
            {t("overview.delete_sla")}
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
