import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { Button, HStack, List, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetSitesTemplateMutation,
  useImportSites,
} from "../hooks/sitesMutations";
import { LuDownload, LuFileUp } from "react-icons/lu";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";

interface ImportSitesModalProps {
  params: any;
}

export default function ImportSitesModal({ params }: ImportSitesModalProps) {
  const { t } = useTranslation("sites");
  const [open, setOpen] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [selectedCompanyId, setSelectedCompanyId] = useState<string[]>([]);
  const [isSuccess, setIsSuccess] = useState(false);

  const { data: companiesData, isLoading: isLoadingCompanies } =
    useGetAllCompanies({});

  useEffect(() => {
    if (params.company_id) {
      setSelectedCompanyId([params.company_id.toString()]);
    }
  }, [params.company_id]);

  const companyOptions =
    companiesData?.data?.data.map((company) => ({
      label: company.name,
      value: company.id.toString(),
    })) || [];

  const { mutate: downloadTemplate, isPending: isDownloading } =
    useGetSitesTemplateMutation();
  const { mutate: importSites, isPending: isImporting } = useImportSites();

  const handleDownloadTemplate = () => {
    downloadTemplate(
      {},
      {
        onSuccess: (response: any) => {
          const url = window.URL.createObjectURL(new Blob([response.data]));
          const link = document.createElement("a");
          link.href = url;
          link.setAttribute("download", `sites_template.xlsx`);
          document.body.appendChild(link);
          link.click();
          link.remove();
          window.URL.revokeObjectURL(url);
        },
      },
    );
  };

  const handleImport = () => {
    if (!file || selectedCompanyId.length === 0) return;

    const formData = new FormData();
    formData.append("file", file);
    formData.append("company_id", selectedCompanyId[0]);

    Object.entries(params).forEach(([key, value]) => {
      if (
        key !== "page" &&
        key !== "per_page" &&
        key !== "company_id" &&
        value
      ) {
        formData.append(key, String(value));
      }
    });

    importSites(formData, {
      onSuccess: () => {
        setIsSuccess(true);
      },
    });
  };

  const resetAndClose = () => {
    setOpen(false);
    setFile(null);
    setSelectedCompanyId([]);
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
        title={t("import_sites.title")}
        description={t("import_sites.description")}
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
                title={t("import_sites.instructions_title")}
                status="info"
                variant="subtle"
              >
                <List.Root variant="plain" gap="1">
                  <List.Item fontSize="xs">
                    • {t("import_sites.instruction_1")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("import_sites.instruction_2")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("import_sites.instruction_3")}
                  </List.Item>
                  <List.Item fontSize="xs">
                    • {t("import_sites.instruction_4")}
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
                {t("import_sites.download_template")}
              </Button>

              <BaseSelect
                autoSelectSingle
                options={companyOptions}
                label={t("import_sites.company_selection")}
                placeholder={t("import_sites.company_placeholder")}
                loading={isLoadingCompanies}
                value={selectedCompanyId}
                onValueChange={(e) => setSelectedCompanyId(e.value)}
              />

              <BaseFileUpload
                accept={".xlsx,.xls"}
                maxFiles={1}
                onFileChange={(e) => setFile(e.acceptedFiles[0] || null)}
                label={t("import_sites.upload_label")}
              />

              <HStack justifyContent="end" mt="4">
                <Button variant="outline" onClick={() => setOpen(false)}>
                  {t("import_sites.cancel_button")}
                </Button>
                <Button
                  colorPalette="brand"
                  onClick={handleImport}
                  loading={isImporting}
                  disabled={!file || selectedCompanyId.length === 0}
                >
                  {t("import_sites.import_button")}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
