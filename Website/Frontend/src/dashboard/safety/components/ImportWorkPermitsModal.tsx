import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { Button, HStack, List, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetWorkPermitsTemplateMutation,
  useImportWorkPermits,
} from "../hooks/safetyMutations";
import { LuDownload, LuFileUp } from "react-icons/lu";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";
import { useParams } from "react-router";
import { usePermissions } from "@/core/hooks/usePermissions";

interface ImportWorkPermitsModalProps {
  params: any;
}

export default function ImportWorkPermitsModal({
  params,
}: ImportWorkPermitsModalProps) {
  const { t, i18n } = useTranslation("safety");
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
      setSelectedSiteId([id || params.site_id.toString()]);
    }
  }, [id, params.site_id]);

  const siteOptions =
    sitesData?.data?.data.map((site) => ({
      label:
        site.name[i18n.language as "en" | "ar"] || (site.name.en as string),
      value: site.id.toString(),
    })) || [];

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetWorkPermitsTemplateMutation();
  const { mutate: importWorkPermits, isPending: isImporting } =
    useImportWorkPermits();

  const handleDownloadTemplate = () => {
    // CC-27: the template lists the categories of the site the file is for.
    downloadTemplate(
      { site_id: selectedSiteId[0] },
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", `work_permits_template.xlsx`);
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

    importWorkPermits(formData, {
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
      <Button
        size="sm"
        variant="outline"
        onClick={() => setOpen(true)}
        textTransform="capitalize">
        <LuFileUp />
        {t("work_permit.actions.import")}
      </Button>

      <BaseDialog
        title={t("work_permit.import_work_permits.title")}
        description={t("work_permit.import_work_permits.description")}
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
                title={t("work_permit.import_work_permits.instructions_title")}
                status="info"
                variant="subtle">
                <List.Root variant="plain" gap="1">
                  <List.Item fontSize="xs">
                    • {t("work_permit.import_work_permits.instruction_1")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("work_permit.import_work_permits.instruction_2")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("work_permit.import_work_permits.instruction_3")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("work_permit.import_work_permits.instruction_4")}
                  </List.Item>
                </List.Root>
              </BaseAlert>

              <Button
                variant="outline"
                size="sm"
                width="fit-content"
                onClick={handleDownloadTemplate}
                loading={isDownloading}>
                <LuDownload />
                {t("work_permit.import_work_permits.download_template")}
              </Button>

              {!id && (
                <BaseSelect
                  autoSelectSingle
                  options={siteOptions}
                  label={t("create_work_permit.sites")}
                  placeholder={t("create_work_permit.placeholders.sites")}
                  loading={isLoadingSites}
                  value={selectedSiteId}
                  onValueChange={(e) => setSelectedSiteId(e.value)}
                />
              )}

              <BaseFileUpload
                accept={".xlsx,.xls"}
                maxFiles={1}
                onFileChange={(e) => setFile(e.acceptedFiles[0] || null)}
                label={t("work_permit.import_work_permits.upload_label")}
              />

              <HStack justifyContent="end" mt="4">
                <Button variant="outline" onClick={() => setOpen(false)}>
                  {t("work_permit.import_work_permits.cancel_button")}
                </Button>
                <Button
                  colorPalette="brand"
                  onClick={handleImport}
                  loading={isImporting}
                  disabled={!file || selectedSiteId.length === 0}>
                  {t("work_permit.import_work_permits.import_button")}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
