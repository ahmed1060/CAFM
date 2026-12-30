import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { SimpleGrid, type SelectValueChangeDetails } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useEffect, useState } from "react";
import type { OpenPPMsFiltersType } from "../types/ppms.types";
import {
  ppmsFrequencyOptions,
  ppmsOverviewStatusOptions,
} from "../utils/ppms.constants";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useParams, useSearchParams } from "react-router";
import DateRangeFilter from "@/dashboard/reports/dashboard/components/DateRangeFilter";
import { usePermissions } from "@/core/hooks/usePermissions";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import {
  localizedName,
  useGetDepartmentOptions,
} from "@/dashboard/requests/hooks/departmentOptionsQuery";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

interface OpenPPMsFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: OpenPPMsFiltersType) => void;
  filters?: OpenPPMsFiltersType;
  isLoading: boolean;
}

export default function OpenPPMsFilters({
  count,
  total,
  onFiltersChange,
  filters,
  isLoading,
}: OpenPPMsFiltersProps) {
  const { id } = useParams();
  const { t, i18n } = useTranslation("ppms");
  const ppmStatuses = useEnumOptions(ppmsOverviewStatusOptions);
  const frequencies = useEnumOptions(ppmsFrequencyOptions);
  const [searchParams] = useSearchParams();
  const currentLang = i18n.language as "en" | "ar";
  const { checkPermission } = usePermissions();

  const { data: sites, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const [_filters, setFilters] = useState<OpenPPMsFiltersType>({
    search_key: filters?.search_key || searchParams.get("search_key") || "",
    status: filters?.status ?? (searchParams.get("status") || ""),
    frequency: filters?.frequency ?? (searchParams.get("frequency") || ""),
    site_id: filters?.site_id || searchParams.get("site_id") || "",
    department_id: filters?.department_id || searchParams.get("department_id") || "",
    service_class:
      filters?.service_class || searchParams.get("service_class") || "",
    spare_part_class:
      filters?.spare_part_class || searchParams.get("spare_part_class") || "",
    start_date: filters?.start_date || searchParams.get("start_date") || "",
    end_date: filters?.end_date || searchParams.get("end_date") || "",
  });

  const { data: departments, isLoading: isLoadingDepartments } = useGetDepartmentOptions();
  const departmentOptions = [
    { label: t("filters.all_departments"), value: "" },
    ...(departments?.map((department) => ({
      label: localizedName(department.name, i18n.language),
      value: String(department.id),
    })) ?? []),
  ];

  const sitesOptions =
    sites?.data?.data.map((site) => ({
      label: site.name[currentLang] || site.name.en,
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

  useEffect(() => {
    if (filters) {
      setFilters((prev) => ({
        ...prev,
        ...filters,
        status: String(filters.status ?? ""),
        service_class: String(filters.service_class ?? ""),
        spare_part_class: String(filters.spare_part_class ?? ""),
        site_id: String(filters.site_id ?? ""),
        department_id: String(filters.department_id ?? ""),
        frequency: String(filters.frequency ?? ""),
        start_date: String(filters.start_date ?? ""),
        end_date: String(filters.end_date ?? ""),
        search_key: String(filters.search_key ?? ""),
      }));
    }
  }, [filters]);

  useEffect(() => {
    setFilters((prev) => ({
      ...prev,
      search_key: searchParams.get("search_key") || "",
      status: searchParams.get("status") || "",
      frequency: searchParams.get("frequency") || "",
      site_id: searchParams.get("site_id") || "",
      department_id: searchParams.get("department_id") || "",
      service_class: searchParams.get("service_class") || "",
      spare_part_class: searchParams.get("spare_part_class") || "",
      start_date: searchParams.get("start_date") || "",
      end_date: searchParams.get("end_date") || "",
    }));
  }, [searchParams]);

  return (
    <FiltersContainer count={count} total={total}>
      <SimpleGrid
        columns={{ base: 1, md: 2, lg: 4 }}
        alignItems="center"
        gap="4">
        {/* date range filter */}
        <DateRangeFilter
          startDate={_filters.start_date}
          endDate={_filters.end_date}
          onApply={(range) => {
            const newFilters = {
              ..._filters,
              start_date: range.startDate,
              end_date: range.endDate,
            };
            setFilters(newFilters);
            onFiltersChange(newFilters);
          }}
          onReset={() => {
            const newFilters = {
              ..._filters,
              start_date: "",
              end_date: "",
            };
            setFilters(newFilters);
            onFiltersChange(newFilters);
          }}
        />

        {/* status filter */}
        <BaseField>
          <BaseSelect
            value={[String(_filters.status ?? "")]}
            loading={isLoading}
            options={[
              { label: t("filters.all_status"), value: "" },
              ...ppmStatuses.map((opt) => ({
                label: t(`overview.${opt.value}`, { defaultValue: opt.label }),
                value: opt?.value?.toString(),
              })),
            ]}
            placeholder={t("filters.status")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "status")}
          />
        </BaseField>

        {/* frequency filter */}
        <BaseField>
          <BaseSelect
            loading={isLoading}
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
            value={[_filters.frequency]}
          />
        </BaseField>

        {/* site filter */}
        <PermissionGuard permission="sites.view_list">
          {!id && (
            <BaseField>
              <BaseSelect
                loading={isFetchingSites || isLoading}
                value={[String(_filters.site_id)]}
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

        {/* department filter (P1-32, contract C4) */}
        <BaseField>
          <BaseSelect
            loading={isLoadingDepartments}
            options={departmentOptions}
            placeholder={t("filters.department")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "department_id")}
            value={[String(_filters.department_id ?? "")]}
          />
        </BaseField>

        {/* service type filter */}
        <BaseField>
          <BaseSelect
            loading={isFetchingSites || isLoading}
            options={[
              { label: t("filters.all_services"), value: "" },
              { label: t("filters.soft_services"), value: "1" },
              { label: t("filters.hard_services"), value: "2" },
            ]}
            placeholder={t("filters.service_type")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "service_class")}
            value={[String(_filters.service_class)]}
          />
        </BaseField>

        {/* spare part filter  'with or without spare part'*/}
        <BaseField>
          <BaseSelect
            loading={isLoading}
            options={[
              { label: t("filters.all_assets"), value: "" },
              { label: t("filters.with_spare_part"), value: "1" },
              { label: t("filters.without_spare_part"), value: "2" },
            ]}
            placeholder={t("filters.spare_parts")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "spare_part_class")}
            value={[String(_filters.spare_part_class)]}
          />
        </BaseField>
      </SimpleGrid>
    </FiltersContainer>
  );
}
