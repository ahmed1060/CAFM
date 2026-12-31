import BaseImportDialog from "@/core/components/ui/import/BaseImportDialog";
import ImportSiteField from "@/core/components/ui/import/ImportSiteField";
import { useImportSite } from "@/core/hooks/useImportSite";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetMaintenanceTasksTemplateMutation,
  useImportMaintenanceTasks,
} from "../hooks/ppmsMutations";

interface ImportMaintenanceTasksModalProps {
  checklistId?: string | number;
  /** The site of the checklist the page shows. */
  siteId?: number;
}

export default function ImportMaintenanceTasksModal({
  checklistId,
  siteId,
}: ImportMaintenanceTasksModalProps) {
  const { t } = useTranslation("ppms");
  const [open, setOpen] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);
  const site = useImportSite(siteId);

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetMaintenanceTasksTemplateMutation();
  const { mutate: importTasks, isPending: isImporting } =
    useImportMaintenanceTasks(checklistId);

  const handleDownloadTemplate = () => {
    downloadTemplate(
      { site_id: site.siteId },
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", `maintenance_tasks_template.xlsx`);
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

    importTasks(formData, {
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
    <BaseImportDialog
      open={open}
      onOpenChange={(details) => {
        setOpen(details.open);
        if (!details.open) setIsSuccess(false);
      }}
      title={t("tasks.import_tasks.title")}
      description={t("tasks.import_tasks.description")}
      instructionsTitle={t("tasks.import_tasks.instructions_title")}
      instructions={[
        t("tasks.import_tasks.instruction_1"),
        t("tasks.import_tasks.instruction_2"),
        t("tasks.import_tasks.instruction_3"),
        t("tasks.import_tasks.instruction_4"),
      ]}
      onDownloadTemplate={handleDownloadTemplate}
      isDownloadingTemplate={isDownloading}
      downloadTemplateLabel={t("tasks.import_tasks.download_template")}
      file={file}
      onFileChange={setFile}
      uploadLabel={t("tasks.import_tasks.upload_label")}
      onImport={handleImport}
      isImporting={isImporting}
      importDisabled={!site.siteId}
      siteField={<ImportSiteField site={site} />}
      templateDisabled={!site.siteId}
      isSuccess={isSuccess}
      onSuccessDone={resetAndClose}
      cancelLabel={t("tasks.import_tasks.cancel_button")}
      importLabel={t("tasks.import_tasks.import_button")}
    />
  );
}
