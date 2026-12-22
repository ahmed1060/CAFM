import { useTranslation } from "react-i18next";
import { Controller, type Control, type FieldValues, type Path } from "react-hook-form";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { siteDomainOptions } from "../utils/sites.constants";

/**
 * The site's domain (Facility / Industrial / Both), chosen when the site is made (owner
 * decision, Dec 22). A Facility site can't hold Industrial machines; the server refuses that
 * and refuses turning a site that has machines into Facility.
 */
export default function SiteDomainField<T extends FieldValues>({
  control,
  name,
  error,
}: {
  control: Control<T>;
  name: Path<T>;
  error?: string;
}) {
  const { t } = useTranslation("sites");

  return (
    <Controller
      control={control}
      name={name}
      render={({ field }) => (
        <BaseField
          label={t("form.site_domain")}
          helperText={t("form.site_domain_help")}
          error={error}
          invalid={!!error}>
          <BaseSelect
            options={siteDomainOptions}
            placeholder={t("form.site_domain")}
            value={field.value ? [String(field.value)] : []}
            onValueChange={(e) => field.onChange(e.value[0] ? Number(e.value[0]) : undefined)}
          />
        </BaseField>
      )}
    />
  );
}
