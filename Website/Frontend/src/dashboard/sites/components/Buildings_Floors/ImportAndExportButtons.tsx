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
        title="Import & Export Buildings"
        description='Import "Buildings" from a CSV or Excel file.'
        instructions={[
          "Download the template file and fill in building information",
          "Required fields: Building Name (AR / EN) .",
          "Upload the completed CSV or Excel file",
          "System will validate and import buildings automatically",
        ]}
        instructionsTitle="Important instructions"
        onDownloadTemplate={() => {
          exportBuilding({ site_id: Number(siteid) });
        }}
        isDownloadingTemplate={loadingDownloadBuilding}
        downloadTemplateLabel="Download Template"
        children={
          <Text fontSize="sm" fontWeight="medium">
            Upload Completed Template
          </Text>
        }
        importLabel="Import"
        uploadLabel="Upload Building File"
        cancelLabel="Cancel"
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
        title="Import & Export Floors"
        description='Import "Floors" from a CSV or Excel file.'
        instructions={[
          "Download the template file and fill in floors information",
          "Required fields: Floor Name (AR/EN)",
          "Upload the completed CSV or Excel file",
          "System will validate and import floors automatically",
        ]}
        instructionsTitle="Important instructions"
        onDownloadTemplate={() => {
          exportFloors({ site_id: Number(siteid) });
        }}
        isDownloadingTemplate={loadingDownloadFloors}
        downloadTemplateLabel="Download Template"
        children={
          <Text fontSize="sm" fontWeight="medium">
            Upload Completed Template
          </Text>
        }
        importLabel="Import"
        uploadLabel="Upload Floor File"
        cancelLabel="Cancel"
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
        title="Import & Export Units"
        description='Import "Units" from a CSV or Excel file.'
        instructions={[
          "Download the template file and fill in unit information",
          "Required fields: Unit Name (AR/EN)",
          "Upload the completed CSV or Excel file",
          "System will validate and import units automatically",
        ]}
        instructionsTitle="Important instructions"
        onDownloadTemplate={() => {
          exportUnits({ site_id: Number(siteid) });
        }}
        isDownloadingTemplate={loadingDownloadUnits}
        downloadTemplateLabel="Download Template"
        children={
          <Text fontSize="sm" fontWeight="medium">
            Upload Completed Template
          </Text>
        }
        importLabel="Import"
        uploadLabel="Upload Units File"
        cancelLabel="Cancel"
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
