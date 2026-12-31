import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import ImportSiteField from "@/core/components/ui/import/ImportSiteField";
import { useImportSite } from "@/core/hooks/useImportSite";
import { Button, HStack, List, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetIncidentsTemplateMutation,
  useImportIncidents,
} from "../hooks/safetyMutations";
import { LuDownload, LuFileUp } from "react-icons/lu";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";

interface ImportIncidentsModalProps {
  params: any;
}

export default function ImportIncidentsModal({
  params,
}: ImportIncidentsModalProps) {
  const { t } = useTranslation("safety");
  const [open, setOpen] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  const site = useImportSite(params.site_id);

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetIncidentsTemplateMutation();
  const { mutate: importIncidents, isPending: isImporting } =
    useImportIncidents();

  const handleDownloadTemplate = () => {
    downloadTemplate(
      { site_id: site.siteId },
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", `incidents_template.xlsx`);
          document.body.appendChild(link);
          link.click();
          link.remove();
          window.URL.revokeObjectURL(url);
        },
      },
    );
  };

  const handleImport = () => {
    if (!file || !site.siteId) return;

    const formData = new FormData();
    formData.append("file", file);

    formData.append("site_id", site.siteId);

    Object.entries(params).forEach(([key, value]) => {
      if (key !== "page" && key !== "per_page" && key !== "site_id" && value) {
        formData.append(key, String(value));
      }
    });

    importIncidents(formData, {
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
        textTransform="capitalize">
        <LuFileUp />
        {t("incidents.actions.import")}
      </Button>

      <BaseDialog
        title={t("incidents.import_incidents.title")}
        description={t("incidents.import_incidents.description")}
        open={open}
        onOpenChange={(details) => {
          setOpen(details.open);
          if (!details.open) setIsSuccess(false);
        }}>
        <VStack alignItems="stretch" gap="4">
          {isSuccess ? (
            <ImportSuccessScreen onDone={resetAndClose} />
          ) : (
            <>
              <BaseAlert
                title={t("incidents.import_incidents.instructions_title")}
                status="info"
                variant="subtle">
                <List.Root variant="plain" gap="1">
                  <List.Item fontSize="xs">
                    • {t("incidents.import_incidents.instruction_1")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("incidents.import_incidents.instruction_2")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("incidents.import_incidents.instruction_3")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("incidents.import_incidents.instruction_4")}
                  </List.Item>
                </List.Root>
              </BaseAlert>

              <ImportSiteField site={site} />

              <Button
                variant="outline"
                size="sm"
                width="fit-content"
                disabled={!site.siteId}
                onClick={handleDownloadTemplate}
                loading={isDownloading}>
                <LuDownload />
                {t("incidents.import_incidents.download_template")}
              </Button>

              <BaseFileUpload
                accept={".xlsx,.xls"}
                maxFiles={1}
                onFileChange={(e) => setFile(e.acceptedFiles[0] || null)}
                label={t("incidents.import_incidents.upload_label")}
              />

              <HStack justifyContent="end" mt="4">
                <Button variant="outline" onClick={() => setOpen(false)}>
                  {t("incidents.import_incidents.cancel_button")}
                </Button>
                <Button
                  colorPalette="brand"
                  onClick={handleImport}
                  loading={isImporting}
                  disabled={!file || !site.siteId}>
                  {t("incidents.import_incidents.import_button")}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
