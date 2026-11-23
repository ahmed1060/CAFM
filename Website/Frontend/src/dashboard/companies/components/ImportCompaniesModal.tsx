import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";
import { Button, HStack, List, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuDownload, LuFileUp } from "react-icons/lu";
import {
  useGetCompaniesTemplateMutation,
  useImportCompanies,
} from "../hooks/companiesMutations";

interface ImportCompaniesModalProps {
  params: any;
}

export default function ImportCompaniesModal({ params }: ImportCompaniesModalProps) {
  const { t } = useTranslation("companies");
  const [open, setOpen] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetCompaniesTemplateMutation();
  const { mutate: importCompanies, isPending: isImporting } = useImportCompanies();

  const handleDownloadTemplate = () => {
    downloadTemplate(
      {},
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", "companies_template.xlsx");
          document.body.appendChild(link);
          link.click();
          link.remove();
          window.URL.revokeObjectURL(url);
        },
      },
    );
  };

  const handleImport = () => {
    if (!file) return;

    const formData = new FormData();
    formData.append("file", file);

    Object.entries(params).forEach(([key, value]) => {
      if (key !== "page" && key !== "per_page" && value) {
        formData.append(key, String(value));
      }
    });

    importCompanies(formData, {
      onSuccess: () => {
        setIsSuccess(true);
      },
    });
  };

  const resetAndClose = () => {
    setOpen(false);
    setFile(null);
    setIsSuccess(false);
  };

  return (
    <>
      <Button
        size="sm"
        variant="outline"
        onClick={() => setOpen(true)}
        textTransform="capitalize"
      >
        <LuFileUp />
        {t("actions.import")}
      </Button>

      <BaseDialog
        title={t("import_companies.title")}
        description={t("import_companies.description")}
        open={open}
        onOpenChange={(details) => {
          setOpen(details.open);
          if (!details.open) setIsSuccess(false);
        }}
      >
        <VStack alignItems="stretch" gap="4">
          {isSuccess ? (
            <ImportSuccessScreen onDone={resetAndClose} />
          ) : (
            <>
              <BaseAlert
                title={t("import_companies.instructions_title")}
                status="info"
                variant="subtle"
              >
                <List.Root variant="plain" gap="1">
                  <List.Item fontSize="xs">
                    • {t("import_companies.instruction_1")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("import_companies.instruction_2")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("import_companies.instruction_3")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("import_companies.instruction_4")}
                  </List.Item>
                </List.Root>
              </BaseAlert>

              <Button
                variant="outline"
                size="sm"
                width="fit-content"
                onClick={handleDownloadTemplate}
                loading={isDownloading}
              >
                <LuDownload />
                {t("import_companies.download_template")}
              </Button>

              <BaseFileUpload
                accept={".xlsx,.xls,.csv"}
                maxFiles={1}
                onFileChange={(e) => setFile(e.acceptedFiles[0] || null)}
                label={t("import_companies.upload_label")}
              />

              <HStack justifyContent="end" mt="4">
                <Button variant="outline" onClick={() => setOpen(false)}>
                  {t("import_companies.cancel_button")}
                </Button>
                <Button
                  colorPalette="brand"
                  onClick={handleImport}
                  loading={isImporting}
                  disabled={!file}
                >
                  {t("import_companies.import_button")}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
