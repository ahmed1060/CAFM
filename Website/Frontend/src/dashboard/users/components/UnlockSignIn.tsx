import BaseConfirm from "@/core/components/ui/dialogs/BaseConfirm";
import { useIsSuperAdmin } from "@/dashboard/sites/hooks/archivedSites";
import { Button } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuLockOpen } from "react-icons/lu";
import { useUnlockSignIn } from "../hooks/usersMutations";

/** Lets someone sign in again after "Too many sign-in attempts": the super admin only, as on the server (CC-37). */
export default function UnlockSignIn({ userId }: { userId: number }) {
  const { t } = useTranslation("users");
  const isSuperAdmin = useIsSuperAdmin();
  const { mutate: unlock, isPending } = useUnlockSignIn(userId);
  const [asking, setAsking] = useState(false);

  if (!isSuperAdmin) return null;

  return (
    <>
      <Button variant="outline" size="sm" onClick={() => setAsking(true)}>
        <LuLockOpen />
        {t("view_user.actions.unlock_sign_in")}
      </Button>
      {asking && (
        <BaseConfirm
          open
          onOpenChange={(open) => !open && setAsking(false)}
          onConfirm={() => unlock(undefined, { onSettled: () => setAsking(false) })}
          isPending={isPending}
          colorPalette="blue"
          title={t("view_user.unlock.title")}
          description={t("view_user.unlock.description")}
          confirmText={t("view_user.actions.unlock_sign_in")}
        />
      )}
    </>
  );
}
