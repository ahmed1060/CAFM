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
      title="Delete SLA configuration"
      description="This action cannot be undone."
      open={open}
      onOpenChange={(details) => onOpenChange(details.open)}
    >
      <VStack align="stretch" gap="4">
        <Text fontSize="sm">
          Are you sure you want to delete the{" "}
          <Text as="span" fontWeight="bold">
            "{priorityLabel}"
          </Text>{" "}
          SLA configuration? This will remove it from the system.
        </Text>
        <HStack justifyContent="flex-end" gap="3">
          <Button
            variant="outline"
            size="sm"
            onClick={() => onOpenChange(false)}
            disabled={isPending}
          >
            Cancel
          </Button>
          <Button
            colorPalette="red"
            variant="solid"
            size="sm"
            onClick={handleDelete}
            loading={isPending}
          >
            Delete SLA
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
