import { Button, HStack, Text, Textarea, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import BaseDialog from "../components/ui/dialogs/BaseDialog";
import { registerOnBehalfDialog, resolveOnBehalfReason } from "./onBehalfReason";

/** Asks for the reason to act on someone else's work order (P1-18, contract C1). */
export default function OnBehalfReasonDialog() {
  const { t } = useTranslation();
  const [open, setOpen] = useState(false);
  const [reason, setReason] = useState("");

  useEffect(
    () =>
      registerOnBehalfDialog(() => {
        setReason("");
        setOpen(true);
      }),
    [],
  );

  const finish = (value: string | null) => {
    setOpen(false);
    resolveOnBehalfReason(value);
  };

  return (
    <BaseDialog
      open={open}
      title={t("on_behalf.title")}
      onOpenChange={(details) => {
        if (!details.open) finish(null);
      }}>
      <VStack align="stretch" gap={4}>
        <Text color="fg.muted">{t("on_behalf.description")}</Text>
        <Textarea
          aria-label={t("on_behalf.label")}
          placeholder={t("on_behalf.label")}
          value={reason}
          onChange={(e) => setReason(e.target.value)}
          maxLength={1000}
          autoFocus
        />
        <HStack justify="flex-end" gap={3}>
          <Button variant="outline" onClick={() => finish(null)}>
            {t("on_behalf.cancel")}
          </Button>
          <Button disabled={reason.trim() === ""} onClick={() => finish(reason.trim())}>
            {t("on_behalf.confirm")}
          </Button>
        </HStack>
      </VStack>
    </BaseDialog>
  );
}
