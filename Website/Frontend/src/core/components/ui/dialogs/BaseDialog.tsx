import {
  CloseButton,
  Dialog,
  Portal,
  VStack,
  type DialogOpenChangeDetails,
  type DialogRootProps,
} from "@chakra-ui/react";
import React, { useEffect } from "react";

interface BaseDialogProps extends DialogRootProps {
  open: boolean;
  children: React.ReactNode;
  title: string;
  onOpenChange: (details: DialogOpenChangeDetails) => void;
  description?: string;
}
export default function BaseDialog({
  open,
  children,
  title,
  description,
  onOpenChange,
  ...props
}: BaseDialogProps) {
  // handle styles
  useEffect(() => {
    return () => {
      document.body.style.overflow = "";
      document.body.style.pointerEvents = "";
    };
  }, [open]);

  return (
    <Dialog.Root
      placement="center"
      lazyMount
      {...props}
      open={open}
      onOpenChange={onOpenChange}>
      <Portal>
        <Dialog.Backdrop />
        <Dialog.Positioner>
          <Dialog.Content maxHeight="90vh" overflowY="auto">
            <Dialog.Header>
              <VStack alignItems="start" gap="1">
                <Dialog.Title>{title}</Dialog.Title>
                {description && (
                  <Dialog.Description>{description}</Dialog.Description>
                )}
              </VStack>
            </Dialog.Header>
            <Dialog.Body>{children}</Dialog.Body>
            <Dialog.CloseTrigger asChild>
              <CloseButton size="sm" />
            </Dialog.CloseTrigger>
          </Dialog.Content>
        </Dialog.Positioner>
      </Portal>
    </Dialog.Root>
  );
}
