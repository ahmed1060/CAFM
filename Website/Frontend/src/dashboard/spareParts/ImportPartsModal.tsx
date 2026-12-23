// V7 parts catalog: load the parts file (sheet "Spare Parts") for one site. The import runs in the
// background like the other imports; each row's Asset ID is matched to a machine's serial number at
// that site, and an empty cell never clears a stored value.
import BaseAlert from "@/core/components/ui/Alerts/BaseAlert";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseFileUpload from "@/core/components/ui/form/BaseFileUpload";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import ImportSuccessScreen from "@/core/components/ui/import/ImportSuccessScreen";
import { Button, Checkbox, HStack, List, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuDownload, LuFileUp } from "react-icons/lu";
import { useImportParts, usePartsTemplate } from "./spareParts.hooks";

type Option = { label: string; value: string };

export default function ImportPartsModal({ siteOptions, siteId }: { siteOptions: Option[]; siteId: string | null }) {
  const { t } = useTranslation("assets");
  const [open, setOpen] = useState(false);
  const [file, setFile] = useState<File | null>(null);
  const [site, setSite] = useState<string[]>(siteId ? [siteId] : []);
  const [critical, setCritical] = useState(false);
  const [done, setDone] = useState(false);
  const template = usePartsTemplate();
  const importParts = useImportParts();

  const reset = () => {
    setOpen(false);
    setFile(null);
    setCritical(false);
    setDone(false);
  };

  const downloadTemplate = () =>
    template.mutate(undefined, {
      onSuccess: (response: any) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", "spare_parts_template.xlsx");
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });

  const upload = () => {
    if (!file || site.length === 0) return;
    const form = new FormData();
    form.append("file", file);
    form.append("site_id", site[0]);
    if (critical) form.append("critical", "1");
    importParts.mutate(form, { onSuccess: () => setDone(true) });
  };

  return (
    <>
      <Button size="sm" variant="outline" onClick={() => { setSite(siteId ? [siteId] : []); setOpen(true); }}>
        <LuFileUp /> {t("spare_parts.import.button")}
      </Button>
      <BaseDialog
        title={t("spare_parts.import.title")}
        description={t("spare_parts.import.description")}
        open={open}
        onOpenChange={(details) => (details.open ? setOpen(true) : reset())}>
        <VStack alignItems="stretch" gap="4">
          {done ? (
            <ImportSuccessScreen onDone={reset} />
          ) : (
            <>
              <BaseAlert title={t("spare_parts.import.rules_title")} status="info" variant="subtle">
                <List.Root variant="plain" gap="1">
                  {[1, 2, 3, 4].map((n) => (
                    <List.Item key={n} fontSize="xs">• {t(`spare_parts.import.rule_${n}`)}</List.Item>
                  ))}
                </List.Root>
              </BaseAlert>
              <Button variant="outline" size="sm" width="fit-content" onClick={downloadTemplate} loading={template.isPending}>
                <LuDownload /> {t("spare_parts.import.template")}
              </Button>
              <BaseSelect options={siteOptions} label={t("spare_parts.site")} placeholder={t("spare_parts.pick_site")}
                value={site} onValueChange={(e) => setSite(e.value)} />
              <BaseFileUpload accept=".xlsx,.xls" maxFiles={1} label={t("spare_parts.import.file")}
                onFileChange={(e) => setFile(e.acceptedFiles[0] || null)} />
              <Checkbox.Root size="sm" checked={critical} onCheckedChange={(e) => setCritical(!!e.checked)}>
                <Checkbox.HiddenInput />
                <Checkbox.Control />
                <Checkbox.Label>{t("spare_parts.import.all_critical")}</Checkbox.Label>
              </Checkbox.Root>
              <HStack justifyContent="end">
                <Button variant="outline" onClick={reset}>{t("spare_parts.cancel")}</Button>
                <Button colorPalette="brand" onClick={upload} loading={importParts.isPending} disabled={!file || site.length === 0}>
                  {t("spare_parts.import.start")}
                </Button>
              </HStack>
            </>
          )}
        </VStack>
      </BaseDialog>
    </>
  );
}
