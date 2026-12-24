import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  Input,
  SimpleGrid,
  type SelectValueChangeDetails,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useState } from "react";
import type { OpenPPMsFiltersType } from "../types/ppms.types";
import {
  ppmsFrequencyOptions,
  ppmsStatusOptions,
} from "../utils/ppms.constants";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useParams } from "react-router";
import { usePermissions } from "@/core/hooks/usePermissions";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

interface PPMsFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: OpenPPMsFiltersType) => void;
}

let timeout: ReturnType<typeof setTimeout> | null = null;

export default function PPMsFilters({
  count,
  total,
  onFiltersChange,
}: PPMsFiltersProps) {
  const { id } = useParams();
  const { t, i18n } = useTranslation("ppms");
  const planStatuses = useEnumOptions(ppmsStatusOptions);
  const frequencies = useEnumOptions(ppmsFrequencyOptions);
  const { checkPermission } = usePermissions();

  const { data: sites, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const [filters, setFilters] = useState<OpenPPMsFiltersType>({
    search_key: "",
    status: "",
    frequency: "",
    site_id: "",
    service_class: "",
  });

  const currentLang = i18n.language as "en" | "ar";

  const sitesOptions =
    sites?.data?.data.map((site) => ({
      label: site.name[currentLang],
      value: site.id.toString(),
    })) || [];

  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev: OpenPPMsFiltersType) => {
      const newFilters: OpenPPMsFiltersType = { ...prev, [key]: value };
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
      setFilters((prev: OpenPPMsFiltersType) => {
        const newFilters: OpenPPMsFiltersType = { ...prev, [name]: value };
        onFiltersChange(newFilters);
        return newFilters;
      });
    }, 500);
  };

  return (
    <FiltersContainer count={count} total={total}>
      <SimpleGrid
        columns={{ base: 1, md: 2, lg: 4 }}
        alignItems="center"
        gap="4">
        <BaseField>
          <Input
            variant="subtle"
            placeholder={t("filters.search_plans")}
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
            value={[filters.status]}
            options={[
              { label: t("filters.all_status"), value: "" },
              ...planStatuses.map((opt) => ({
                label: opt.label,
                value: opt?.value?.toString(),
              })),
            ]}
            placeholder={t("filters.status")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "status")}
          />
        </BaseField>

        <BaseField>
          <BaseSelect
            options={[
              { label: t("filters.all_frequencies"), value: "" },
              ...frequencies.map((opt) => ({
                label: t(`frequencies.${opt.value}`, { defaultValue: opt.label }),
                value: opt?.value?.toString(),
              })),
            ]}
            placeholder={t("filters.frequency")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "frequency")}
            value={[filters.frequency]}
          />
        </BaseField>
        <PermissionGuard permission="sites.view_list">
          {!id && (
            <BaseField>
              <BaseSelect
                loading={isFetchingSites}
                value={[filters.site_id]}
                options={[
                  { label: t("filters.all_sites"), value: "" },
                  ...sitesOptions,
                ]}
                placeholder={t("filters.site")}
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
