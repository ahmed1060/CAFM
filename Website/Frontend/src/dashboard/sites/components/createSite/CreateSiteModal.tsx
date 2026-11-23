import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { Button } from "@chakra-ui/react";
import React from "react";
import { useTranslation } from "react-i18next";
import AddSiteForm from "./AddSiteForm";
import { LuPlus } from "react-icons/lu";

export default function CreateSiteModal() {
  const [open, setOpen] = React.useState(false);
  const { t } = useTranslation("sites");

  const closeDialogHandler = () => {
    setOpen(false);
  };

  return (
    <>
      <Button size="sm" onClick={() => setOpen(true)}>
        <LuPlus />
        {t("actions.add_site")}
      </Button>
      <BaseDialog
        title={t("actions.add_site")}
        description={t("actions.add_site_description")}
        open={open}
        onOpenChange={(details) => setOpen(details.open)}
        size="lg"
      >
        <AddSiteForm
          onSuccess={closeDialogHandler}
          onCancel={closeDialogHandler}
        />
      </BaseDialog>
    </>
  );
}
