import BaseImportDialog from "@/core/components/ui/import/BaseImportDialog";
import { Button, HStack, Icon } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuDownload } from "react-icons/lu";
import {
  useGetMaintenanceTasksTemplateMutation,
  useImportMaintenanceTasks,
} from "../hooks/ppmsMutations";

interface ImportMaintenanceTasksModalProps {
  checklistId?: string | number;
  showExportButton?: boolean;
}

export default function ImportMaintenanceTasksModal({
  checklistId,
  showExportButton = true,
}: ImportMaintenanceTasksModalProps) {
  const { t } = useTranslation("ppms");
  const [open, setOpen] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetMaintenanceTasksTemplateMutation();
  const { mutate: importTasks, isPending: isImporting } =
    useImportMaintenanceTasks(checklistId);

  const handleDownloadTemplate = () => {
    downloadTemplate(
      checklistId ? { checklist_id: checklistId } : {},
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
    if (!file) return;

    const formData = new FormData();
    formData.append("file", file);
    if (checklistId) {
      formData.append("checklist_id", String(checklistId));
    }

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
    <HStack gap={3}>
      <BaseImportDialog
        open={open}
        onOpenChange={(details) => {
          setOpen(details.open);
          if (!details.open) setIsSuccess(false);
        }}
        title={t("tasks.import_tasks.title", { defaultValue: "Import Tasks" })}
        description={t("tasks.import_tasks.description", {
          defaultValue: "Import maintenance tasks from a CSV or Excel file.",
        })}
        instructionsTitle={t("tasks.import_tasks.instructions_title", {
          defaultValue: "Import Instructions",
        })}
        instructions={[
          t("tasks.import_tasks.instruction_1", {
            defaultValue:
              "Download the template file and fill in task information",
          }),
          t("tasks.import_tasks.instruction_2", {
            defaultValue:
              "Required fields: Task Name (EN / AR), Task Group, Required flag",
          }),
          t("tasks.import_tasks.instruction_3", {
            defaultValue: "Upload the completed CSV or Excel file",
          }),
          t("tasks.import_tasks.instruction_4", {
            defaultValue:
              "System will validate and import maintenance tasks automatically",
          }),
        ]}
        onDownloadTemplate={handleDownloadTemplate}
        isDownloadingTemplate={isDownloading}
        downloadTemplateLabel={t("tasks.import_tasks.download_template", {
          defaultValue: "Download Template",
        })}
        file={file}
        onFileChange={setFile}
        uploadLabel={t("tasks.import_tasks.upload_label", {
          defaultValue: "Drop CSV or Excel file here or click to browse",
        })}
        onImport={handleImport}
        isImporting={isImporting}
        importDisabled={!file}
        isSuccess={isSuccess}
        onSuccessDone={resetAndClose}
        cancelLabel={t("tasks.import_tasks.cancel_button", {
          defaultValue: "Cancel",
        })}
        importLabel={t("tasks.import_tasks.import_button", {
          defaultValue: "Import Tasks",
        })}
      />
      {showExportButton && (
        <Button
          variant="outline"
          size="sm"
          onClick={handleDownloadTemplate}
          loading={isDownloading}>
          <Icon as={LuDownload} />
          {/* {t("tasks.import_tasks.download_template", {
            defaultValue: "Export Template",
          })} */}
          Tasks Template
        </Button>
      )}
    </HStack>
  );
}
