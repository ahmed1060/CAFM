import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import {
  Button,
  HStack,
  List,
  VStack,
  type DialogOpenChangeDetails,
} from "@chakra-ui/react";
import React from "react";
import { LuDownload } from "react-icons/lu";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";
import { useTranslation } from "react-i18next";
import ImportButton from "../buttons/ImportButton";

export interface BaseImportDialogProps {
  // Dialog visibility control
  open: boolean;
  onOpenChange: (details: DialogOpenChangeDetails) => void;

  // Header texts
  title: string;
  description?: string;

  // Instructions card (optional)
  instructionsTitle?: string;
  instructions?: string[];

  // Chosen before the template is downloaded (ImportSiteField)
  siteField?: React.ReactNode;
  templateDisabled?: boolean;

  // Template download options (optional)
  onDownloadTemplate?: () => void;
  isDownloadingTemplate?: boolean;
  downloadTemplateLabel?: string;

  // Extra fields inserted dynamically (e.g. Select Site dropdown)
  children?: React.ReactNode;

  // File Upload component properties
  file: File | null;
  onFileChange: (file: File | null) => void;
  accept?: string;
  maxFiles?: number;
  uploadLabel?: string;

  // Import action trigger
  onImport: () => void;
  isImporting: boolean;
  importDisabled?: boolean;

  // Success flow control
  isSuccess: boolean;
  onSuccessDone: () => void;

  // Translation labels (fallbacks provided)
  cancelLabel?: string;
  importLabel?: string;

  buttonProps?: Partial<React.ComponentProps<typeof ImportButton>>;
}

export default function BaseImportDialog({
  open,
  onOpenChange,
  title,
  description,
  instructionsTitle,
  instructions = [],
  siteField,
  templateDisabled = false,
  onDownloadTemplate,
  isDownloadingTemplate = false,
  downloadTemplateLabel,
  children,
  file,
  onFileChange,
  accept = ".xlsx,.xls",
  maxFiles = 1,
  uploadLabel,
  onImport,
  isImporting,
  importDisabled = false,
  isSuccess,
  onSuccessDone,
  cancelLabel,
  importLabel,
  buttonProps,
}: BaseImportDialogProps) {
  const { t } = useTranslation();

  const handleOpenChange = (details: DialogOpenChangeDetails) => {
    onOpenChange(details);
  };

  return (
    <>
      <ImportButton
        onImport={() => onOpenChange({ open: true })}
        label={title}
        {...buttonProps}
      />
      <BaseDialog
        title={title}
        description={description}
        open={open}
        onOpenChange={handleOpenChange}
      >
        <VStack alignItems="stretch" gap="4">
          {isSuccess ? (
            <ImportSuccessScreen onDone={onSuccessDone} />
          ) : (
            <>
              {instructions && instructions.length > 0 && (
                <BaseAlert
                  title={instructionsTitle}
                  status="info"
                  variant="subtle"
                >
                  <List.Root variant="plain" gap="1">
                    {instructions.map((instruction, index) => (
                      <List.Item key={index} fontSize="xs">
                        • {instruction}
                      </List.Item>
                    ))}
                  </List.Root>
                </BaseAlert>
              )}

              {siteField}

              {onDownloadTemplate && (
                <Button
                  variant="outline"
                  size="sm"
                  width="fit-content"
                  onClick={onDownloadTemplate}
                  loading={isDownloadingTemplate}
                  disabled={templateDisabled}
                >
                  <LuDownload />
                  {downloadTemplateLabel ||
                    t("import.download_template") ||
                    "Download Template"}
                </Button>
              )}

              {children}

              <BaseFileUpload
                accept={accept}
                maxFiles={maxFiles}
                onFileChange={(e) => onFileChange(e.acceptedFiles[0] || null)}
                label={uploadLabel}
              />

              <HStack justifyContent="end" mt="4">
                <Button
                  variant="outline"
                  onClick={() => onOpenChange({ open: false })}
                >
                  {cancelLabel || t("actions.cancel") || "Cancel"}
                </Button>
                <Button
                  colorPalette="brand"
                  onClick={onImport}
                  loading={isImporting}
                  disabled={!file || importDisabled}
                >
                  {importLabel || t("actions.import") || "Import"}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
