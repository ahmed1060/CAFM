import { Button, HStack, Text, VStack } from "@chakra-ui/react";
import BaseDialog from "./BaseDialog";
import { useTranslation } from "react-i18next";

interface BaseConfirmProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  onConfirm: () => void;
  title: string;
  description: string;
  confirmText?: string;
  cancelText?: string;
  isPending?: boolean;
  colorPalette?: string;
}

export default function BaseConfirm({
  open,
  onOpenChange,
  onConfirm,
  title,
  description,
  confirmText,
  cancelText,
  isPending,
  colorPalette = "red",
}: BaseConfirmProps) {
  const { t } = useTranslation();

  return (
    <BaseDialog
      open={open}
      onOpenChange={(details) => onOpenChange(details.open)}
      title={title}
    >
      <VStack alignItems="stretch" gap="6">
        <Text color="gray.600">{description}</Text>
        <HStack justifyContent="flex-end" gap="3">
          <Button
            variant="outline"
            onClick={() => onOpenChange(false)}
            disabled={isPending}
          >
            {cancelText || t("translation:actions.cancel")}
          </Button>
          <Button
            colorPalette={colorPalette}
            onClick={() => {
              onConfirm();
            }}
            loading={isPending}
          >
            {confirmText || t("translation:actions.confirm")}
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
