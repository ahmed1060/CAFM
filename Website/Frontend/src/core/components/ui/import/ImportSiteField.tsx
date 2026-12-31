import { useTranslation } from "react-i18next";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import type { useImportSite } from "@/core/hooks/useImportSite";

export default function ImportSiteField({ site }: { site: ReturnType<typeof useImportSite> }) {
  const { t } = useTranslation();
  return (
    <BaseSelect
      autoSelectSingle
      options={site.options}
      label={t("import.site")}
      placeholder={t("import.site_placeholder")}
      loading={site.loading}
      value={site.siteId ? [site.siteId] : []}
      onValueChange={(e) => site.pick(e.value[0] ?? null)}
    />
  );
}
