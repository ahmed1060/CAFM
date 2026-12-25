import { useTranslation } from "react-i18next";
import { useState } from "react";
import { useParams } from "react-router";
import BaseImportDialog from "@/core/components/ui/import/BaseImportDialog";
import {
  useExportBuilding,
  useExportFloors,
  useExportUnits,
  useImportBuilding,
  useImportFloors,
  useImportUnits,
} from "../../hooks/sitesMutations";
import { HStack, Text } from "@chakra-ui/react";

export function ImportAndExportButtons() {
  const { t } = useTranslation("sites");
  const { id: siteid } = useParams();

  const [open, setOpen] = useState({
    building: false,
    floor: false,
    unit: false,
  });
  //  export files hooks
  const { mutate: exportBuilding, isPending: loadingDownloadBuilding } =
    useExportBuilding();

  const { mutate: exportFloors, isPending: loadingDownloadFloors } =
    useExportFloors();

  const { mutate: exportUnits, isPending: loadingDownloadUnits } =
    useExportUnits();

  // import files hooks
  const { mutate: importBuilding, isPending: isImportingBuilding } =
    useImportBuilding();

  const { mutate: importFloors, isPending: isImportingFloors } =
    useImportFloors();

  const { mutate: importUnits, isPending: isImportingUnits } = useImportUnits();

  const [file, setFile] = useState<File | null>(null);
  const [isSuccess, setIsSuccess] = useState(false);

  const handleImportBuildings = () => {
    if (!file || !siteid) return;
    const formData = new FormData();
    formData.append("file", file);
    formData.append("site_id", siteid.toString());
    importBuilding(formData, {
      onSuccess: () => {
        setIsSuccess(true);
      },
    });
  };
  const handleImportFloors = () => {
    if (!file || !siteid) return;
    const formData = new FormData();
    formData.append("file", file);
    formData.append("site_id", siteid.toString());
    importFloors(formData, {
      onSuccess: () => {
        setIsSuccess(true);
      },
    });
  };
  const handleImportUnits = () => {
    if (!file || !siteid) return;
    const formData = new FormData();
    formData.append("file", file);
    formData.append("site_id", siteid.toString());
    importUnits(formData, {
      onSuccess: () => {
        setIsSuccess(true);
      },
    });
  };

  const resetAndClose = () => {
    setOpen((prev) => ({ ...prev, building: false }));
    setFile(null);
    setIsSuccess(false);
  };
  return (
    /*  import & export buttons  */

    <HStack flexWrap="wrap">
      {/* import & exportbuidling dialog  */}
      <BaseImportDialog
        buttonProps={{
          size: "xs",
          variant: "solid",
        }}
        open={open.building}
        onOpenChange={(details) => {
          setOpen((prev) => ({ ...prev, building: details.open }));
          if (!details.open) {
            setFile(null);
            setIsSuccess(false);
          }
        }}
        title={t("imports.buildings.title")}
        description={t("imports.buildings.description")}
        instructions={[
          t("imports.buildings.step_download"),
          t("imports.buildings.step_fields"),
          t("imports.step_upload"),
          t("imports.buildings.step_auto"),
        ]}
        instructionsTitle={t("imports.instructions_title")}
        onDownloadTemplate={() => {
          exportBuilding({ site_id: Number(siteid) });
        }}
        isDownloadingTemplate={loadingDownloadBuilding}
        downloadTemplateLabel={t("imports.download_template")}
        children={
          <Text fontSize="sm" fontWeight="medium">
            {t("imports.upload_completed")}
          </Text>
        }
        importLabel={t("imports.import")}
        uploadLabel={t("imports.buildings.upload")}
        cancelLabel={t("translation:actions.cancel")}
        isSuccess={isSuccess}
        importDisabled={!file}
        isImporting={isImportingBuilding}
        onImport={handleImportBuildings}
        file={file}
        onSuccessDone={resetAndClose}
        onFileChange={setFile}
      />
      {/* import & export floors dialog */}
      <BaseImportDialog
        buttonProps={{
          size: "xs",
        }}
        open={open.floor}
        onOpenChange={(details) => {
          setOpen((prev) => ({ ...prev, floor: details.open }));
          if (!details.open) {
            setFile(null);
            setIsSuccess(false);
          }
        }}
        title={t("imports.floors.title")}
        description={t("imports.floors.description")}
        instructions={[
          t("imports.floors.step_download"),
          t("imports.floors.step_fields"),
          t("imports.step_upload"),
          t("imports.floors.step_auto"),
        ]}
        instructionsTitle={t("imports.instructions_title")}
        onDownloadTemplate={() => {
          exportFloors({ site_id: Number(siteid) });
        }}
        isDownloadingTemplate={loadingDownloadFloors}
        downloadTemplateLabel={t("imports.download_template")}
        children={
          <Text fontSize="sm" fontWeight="medium">
            {t("imports.upload_completed")}
          </Text>
        }
        importLabel={t("imports.import")}
        uploadLabel={t("imports.floors.upload")}
        cancelLabel={t("translation:actions.cancel")}
        isSuccess={isSuccess}
        importDisabled={!file}
        isImporting={isImportingFloors}
        onImport={handleImportFloors}
        file={file}
        onSuccessDone={resetAndClose}
        onFileChange={setFile}
      />
      {/* import & export units dialog */}
      <BaseImportDialog
        buttonProps={{
          size: "xs",
        }}
        open={open.unit}
        onOpenChange={(details) => {
          setOpen((prev) => ({ ...prev, unit: details.open }));
          if (!details.open) {
            setFile(null);
            setIsSuccess(false);
          }
        }}
        title={t("imports.units.title")}
        description={t("imports.units.description")}
        instructions={[
          t("imports.units.step_download"),
          t("imports.units.step_fields"),
          t("imports.step_upload"),
          t("imports.units.step_auto"),
        ]}
        instructionsTitle={t("imports.instructions_title")}
        onDownloadTemplate={() => {
          exportUnits({ site_id: Number(siteid) });
        }}
        isDownloadingTemplate={loadingDownloadUnits}
        downloadTemplateLabel={t("imports.download_template")}
        children={
          <Text fontSize="sm" fontWeight="medium">
            {t("imports.upload_completed")}
          </Text>
        }
        importLabel={t("imports.import")}
        uploadLabel={t("imports.units.upload")}
        cancelLabel={t("translation:actions.cancel")}
        isSuccess={isSuccess}
        importDisabled={!file}
        isImporting={isImportingUnits}
        onImport={handleImportUnits}
        file={file}
        onSuccessDone={resetAndClose}
        onFileChange={setFile}
      />{" "}
    </HStack>
  );
}
