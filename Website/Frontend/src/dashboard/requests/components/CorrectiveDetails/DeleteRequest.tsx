import { useState } from "react";
import { Button, Field, HStack, Text, Textarea, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuTrash2 } from "react-icons/lu";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { useIsSuperAdmin } from "@/dashboard/sites/hooks/archivedSites";
import { useDeleteRequest } from "../../hooks/requestsMutations";

/** Takes a trial or duplicate request out of the lists: the super admin only, as on the server (A9). */
export default function DeleteRequest({ id, number }: { id: number | string; number?: string }) {
  const { t } = useTranslation("requests");
  const isSuperAdmin = useIsSuperAdmin();
  const { mutate: remove, isPending } = useDeleteRequest(id);
  const [asking, setAsking] = useState(false);
  const [reason, setReason] = useState("");

  if (!isSuperAdmin) return null;

  return (
    <>
      <Button mt={3} size="sm" variant="outline" colorPalette="red" onClick={() => setAsking(true)}>
        <LuTrash2 />
        {t("corrective.delete.button")}
      </Button>
      <BaseDialog
        open={asking}
        onOpenChange={({ open }) => !isPending && setAsking(open)}
        title={t("corrective.delete.title", { number: number ?? `#${id}` })}>
        <VStack alignItems="stretch" gap="5">
          <Text color="fg.muted">{t("corrective.delete.description")}</Text>
          <Field.Root required>
            <Field.Label>
              {t("corrective.delete.reason")}
              <Field.RequiredIndicator />
            </Field.Label>
            <Textarea
              value={reason}
              maxLength={500}
              rows={3}
              placeholder={t("corrective.delete.placeholder")}
              onChange={(event) => setReason(event.target.value)}
            />
          </Field.Root>
          <HStack justifyContent="flex-end" gap="3">
            <Button variant="outline" disabled={isPending} onClick={() => setAsking(false)}>
              {t("corrective.delete.cancel")}
            </Button>
            <Button colorPalette="red" loading={isPending} disabled={!reason.trim()} onClick={() => remove(reason.trim())}>
              {t("corrective.delete.confirm")}
            </Button>
          </HStack>
        </VStack>
      </BaseDialog>
    </>
  );
}
