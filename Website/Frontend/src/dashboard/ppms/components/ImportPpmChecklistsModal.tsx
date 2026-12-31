import ImportSiteField from "@/core/components/ui/import/ImportSiteField";
import { useImportSite } from "@/core/hooks/useImportSite";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetPpmChecklistsTemplateMutation,
  useImportPpmChecklists,
} from "../hooks/ppmsMutations";
import { useParams } from "react-router";
import BaseImportDialog from "@/core/components/ui/import/BaseImportDialog";

interface ImportPpmChecklistsModalProps {
  params: any;
}

export default function ImportPpmChecklistsModal({
  params,
}: ImportPpmChecklistsModalProps) {
  const { t } = useTranslation("ppms");
  const [open, setOpen] = useState(false);
  const { id } = useParams();
  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  const site = useImportSite(id || params.site_id);

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetPpmChecklistsTemplateMutation();
  const { mutate: importPpmChecklists, isPending: isImporting } =
    useImportPpmChecklists();

  const handleDownloadTemplate = () => {
    downloadTemplate(
      { site_id: site.siteId },
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", `ppm_checklists_template.xlsx`);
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

    importPpmChecklists(formData, {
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
      <BaseImportDialog
        open={open}
        onOpenChange={(details) => {
          setOpen(details.open);
          if (!details.open) setIsSuccess(false);
        }}
        title={t("ppm_checklists.import_ppm_checklists.title")}
        description={t("ppm_checklists.import_ppm_checklists.description")}
        instructionsTitle={t(
          "ppm_checklists.import_ppm_checklists.instructions_title",
        )}
        instructions={[
          t("ppm_checklists.import_ppm_checklists.instruction_1"),
          t("ppm_checklists.import_ppm_checklists.instruction_2"),
          t("ppm_checklists.import_ppm_checklists.instruction_3"),
          t("ppm_checklists.import_ppm_checklists.instruction_4"),
        ]}
        onDownloadTemplate={handleDownloadTemplate}
        isDownloadingTemplate={isDownloading}
        downloadTemplateLabel={t(
          "ppm_checklists.import_ppm_checklists.download_template",
        )}
        file={file}
        onFileChange={setFile}
        uploadLabel={t("ppm_checklists.import_ppm_checklists.upload_label")}
        onImport={handleImport}
        isImporting={isImporting}
        importDisabled={!site.siteId}
        isSuccess={isSuccess}
        onSuccessDone={resetAndClose}
        siteField={!id && <ImportSiteField site={site} />}
        templateDisabled={!site.siteId}
        cancelLabel={t("ppm_checklists.import_ppm_checklists.cancel_button")}
        importLabel={t("ppm_checklists.import_ppm_checklists.import_button")}
      />
    </>
  );
}
