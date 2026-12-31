import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import ImportSiteField from "@/core/components/ui/import/ImportSiteField";
import { useImportSite } from "@/core/hooks/useImportSite";
import { Button, HStack, List, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetPpmPlansTemplateMutation,
  useImportPpmPlans,
} from "../hooks/ppmsMutations";
import { LuDownload, LuFileUp } from "react-icons/lu";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";
import { useParams } from "react-router";

interface ImportPpmPlansModalProps {
  params: any;
}

export default function ImportPpmPlansModal({
  params,
}: ImportPpmPlansModalProps) {
  const { t } = useTranslation("ppms");
  const [open, setOpen] = useState(false);
  const { id } = useParams();
  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  const site = useImportSite(id || params.site_id);

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetPpmPlansTemplateMutation();
  const { mutate: importPpmPlans, isPending: isImporting } =
    useImportPpmPlans();

  const handleDownloadTemplate = () => {
    downloadTemplate(
      { site_id: site.siteId },
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", `ppm_plans_template.xlsx`);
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

    importPpmPlans(formData, {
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
        {t("ppm_plans.actions.import")}
      </Button>

      <BaseDialog
        title={t("ppm_plans.import_ppm_plans.title")}
        description={t("ppm_plans.import_ppm_plans.description")}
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
                title={t("ppm_plans.import_ppm_plans.instructions_title")}
                status="info"
                variant="subtle">
                <List.Root variant="plain" gap="1">
                  <List.Item fontSize="xs">
                    • {t("ppm_plans.import_ppm_plans.instruction_1")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("ppm_plans.import_ppm_plans.instruction_2")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("ppm_plans.import_ppm_plans.instruction_3")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("ppm_plans.import_ppm_plans.instruction_4")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("ppm_plans.import_ppm_plans.instruction_5")}
                  </List.Item>
                </List.Root>
              </BaseAlert>

              {!id && <ImportSiteField site={site} />}

              <Button
                variant="outline"
                size="sm"
                width="fit-content"
                disabled={!site.siteId}
                onClick={handleDownloadTemplate}
                loading={isDownloading}>
                <LuDownload />
                {t("ppm_plans.import_ppm_plans.download_template")}
              </Button>

              <BaseFileUpload
                accept={".xlsx,.xls"}
                maxFiles={1}
                onFileChange={(e) => setFile(e.acceptedFiles[0] || null)}
                label={t("ppm_plans.import_ppm_plans.upload_label")}
              />

              <HStack justifyContent="end" mt="4">
                <Button variant="outline" onClick={() => setOpen(false)}>
                  {t("ppm_plans.import_ppm_plans.cancel_button")}
                </Button>
                <Button
                  colorPalette="brand"
                  onClick={handleImport}
                  loading={isImporting}
                  disabled={!file || !site.siteId}>
                  {t("ppm_plans.import_ppm_plans.import_button")}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
