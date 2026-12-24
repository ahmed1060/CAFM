import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetPpmChecklistsTemplateMutation,
  useImportPpmChecklists,
} from "../hooks/ppmsMutations";
import { useParams } from "react-router";
import BaseImportDialog from "@/core/components/ui/import/BaseImportDialog";
import { usePermissions } from "@/core/hooks/usePermissions";

interface ImportPpmChecklistsModalProps {
  params: any;
}

export default function ImportPpmChecklistsModal({
  params,
}: ImportPpmChecklistsModalProps) {
  const { t, i18n } = useTranslation("ppms");
  const [open, setOpen] = useState(false);
  const { id } = useParams();
  const [file, setFile] = useState<File | null>(null);
  const [selectedSiteId, setSelectedSiteId] = useState<string[]>([]);
  const [isSuccess, setIsSuccess] = useState(false);
  const { checkPermission } = usePermissions();

  const { data: sitesData, isLoading: isLoadingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  useEffect(() => {
    if (id || params.site_id) {
      setSelectedSiteId([id || params.site_id?.toString()]);
    }
  }, [id, params.site_id]);

  const siteOptions =
    sitesData?.data?.data.map((site) => ({
      label:
        site.name[i18n.language as "en" | "ar"] || (site.name.en as string),
      value: site.id.toString(),
    })) || [];

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetPpmChecklistsTemplateMutation();
  const { mutate: importPpmChecklists, isPending: isImporting } =
    useImportPpmChecklists();

  const handleDownloadTemplate = () => {
    // CC-27: the template lists the categories of the site the file is for.
    downloadTemplate(
      { site_id: selectedSiteId[0] },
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
    if (!file) return;

    const formData = new FormData();
    formData.append("file", file);

    const siteId =
      selectedSiteId.length > 0 ? selectedSiteId[0] : params.site_id;
    if (siteId) {
      formData.append("site_id", siteId.toString());
    }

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
    setSelectedSiteId([]);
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
        importDisabled={selectedSiteId.length === 0}
        isSuccess={isSuccess}
        onSuccessDone={resetAndClose}
        cancelLabel={t("ppm_checklists.import_ppm_checklists.cancel_button")}
        importLabel={t("ppm_checklists.import_ppm_checklists.import_button")}>
        {!id && (
          <BaseSelect
            autoSelectSingle
            options={siteOptions}
            label={t("form.target_site")}
            placeholder={t("form.site_placeholder")}
            loading={isLoadingSites}
            value={selectedSiteId}
            onValueChange={(e) => setSelectedSiteId(e.value)}
          />
        )}
      </BaseImportDialog>
    </>
  );
}
