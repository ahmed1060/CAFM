import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  Input,
  SimpleGrid,
  type SelectValueChangeDetails,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useEffect, useState } from "react";
import type { IncidentFiltersType } from "../types/safety.types";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useParams } from "react-router-dom";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { usePermissions } from "@/core/hooks/usePermissions";
import {
  incidentClassificationOptions,
  incidentSeverityOptions,
  incidentStatusOptions,
} from "../utils/saftey.constants";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

interface IncidentFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: IncidentFiltersType) => void;
}

let timeout: ReturnType<typeof setTimeout> | null = null;

export default function IncidentFilters({
  count,
  total,
  onFiltersChange,
}: IncidentFiltersProps) {
  const { id } = useParams();
  const { t, i18n } = useTranslation("safety");
  const classifications = useEnumOptions(incidentClassificationOptions);
  const severities = useEnumOptions(incidentSeverityOptions);
  const incidentStatuses = useEnumOptions(incidentStatusOptions);
  const currentLang = (i18n.language as "en" | "ar") || "en";
  const { checkPermission } = usePermissions();

  const { data: sites, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const [filters, setFilters] = useState<IncidentFiltersType>({
    search_key: "",
    severity: "",
    status: "",
    classification: "",
    site_id: id || "",
  });

  useEffect(() => {
    if (id) {
      setFilters((prev) => ({ ...prev, site_id: id }));
    }
  }, [id]);

  const siteOptions = [
    { label: t("incidents.filters.all_sites"), value: "" },
    ...(sites?.data?.data?.map((site) => ({
      label: site.name?.[currentLang] || site.name?.en || site.name?.ar || "",
      value: site.id.toString(),
    })) || []),
  ];

  const severityOptions = [
    { label: t("incidents.filters.all_severities"), value: "" },
    ...severities,
  ];

  const statusOptions = [
    { label: t("incidents.filters.all_statuses"), value: "" },
    ...incidentStatuses,
  ];

  const classificationOptions = [
    { label: t("incidents.filters.all_classifications"), value: "" },
    ...classifications,
  ];

  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev: IncidentFiltersType) => {
      const newFilters: IncidentFiltersType = { ...prev, [key]: value };
      onFiltersChange(newFilters);
      return newFilters;
    });
  };

  const handleTextInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    if (timeout) {
      clearTimeout(timeout);
    }
    timeout = setTimeout(() => {
      setFilters((prev: IncidentFiltersType) => {
        const newFilters: IncidentFiltersType = { ...prev, [name]: value };
        onFiltersChange(newFilters);
        return newFilters;
      });
    }, 500);
  };

  return (
    <FiltersContainer count={count} total={total}>
      <SimpleGrid
        columns={{ base: 1, md: 2, lg: id ? 4 : 5 }}
        alignItems="center"
        gap="4">
        <BaseField>
          <Input
            placeholder={t("incidents.filters.search")}
            name="search_key"
            value={filters.search_key}
            onChange={(e) => {
              const { name, value } = e.target;
              setFilters((prev) => ({ ...prev, [name]: value }));
              handleTextInputChange(e);
            }}
          />
        </BaseField>

        <BaseField>
          <BaseSelect
            value={[filters.severity]}
            options={severityOptions}
            placeholder={t("incidents.filters.severity")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "severity")}
          />
        </BaseField>

        <BaseField>
          <BaseSelect
            value={[filters.status]}
            options={statusOptions}
            placeholder={t("incidents.filters.status")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "status")}
          />
        </BaseField>

        <BaseField>
          <BaseSelect
            value={[filters.classification]}
            options={classificationOptions}
            placeholder={t("incidents.filters.classification")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "classification")}
          />
        </BaseField>
        <PermissionGuard permission="sites.view_list">
          {!id && (
            <BaseField>
              <BaseSelect
                loading={isFetchingSites}
                value={[filters.site_id || ""]}
                options={siteOptions}
                placeholder={t("incidents.filters.site")}
                w="full"
                onValueChange={(e) => handleSelectChange(e, "site_id")}
              />
            </BaseField>
          )}
        </PermissionGuard>
      </SimpleGrid>
    </FiltersContainer>
  );
}
