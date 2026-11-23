import { Button, Icon } from "@chakra-ui/react";
import { useState } from "react";
import AddCompanyForm from "../components/AddCompanyForm";
import { useTranslation } from "react-i18next";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { LuPlus } from "react-icons/lu";

export default function AddCompany() {
  const { t } = useTranslation("companies");
  const [open, setOpen] = useState(false);
  const closeDialogHandler = () => {
    setOpen(false);
  };
  return (
    <>
      <Button size="sm" onClick={() => setOpen(true)}>
        <Icon as={LuPlus} />
        {t("add_company")}
      </Button>
      <BaseDialog
        open={open}
        onOpenChange={closeDialogHandler}
        title={t("add_company_header.title")}
        description={t("add_company_header.description")}
      >
        <AddCompanyForm
          onSuccess={closeDialogHandler}
          onCancel={closeDialogHandler}
        />
      </BaseDialog>
    </>
  );
}
