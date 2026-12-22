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
import type { SitesFiltersType } from "../types/sites.types";
import { siteStatusOptions, siteTypeOptions } from "../utils/sites.constants";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { usePermissions } from "@/core/hooks/usePermissions";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

interface SitesFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: SitesFiltersType) => void;
}

let timeout: ReturnType<typeof setTimeout> | null = null;

export default function SitesFilters({
  count,
  total,
  onFiltersChange,
}: SitesFiltersProps) {
  const { t } = useTranslation("sites");
  const { checkPermission } = usePermissions();
  
  const { data: companies, isFetching: isFetchingCompanies } = useGetAllCompanies(
    {},
    {
      enabled: checkPermission("companies.view_list"),
    },
  );

  const [_filters, setFilters] = useState<SitesFiltersType>({
    search_key: "",
    company_id: "",
    status: "",
    site_type: "",
  });

  const companiesOptions =
    companies?.data?.data.map((company) => ({
      label: company.name,
      value: company.id.toString(),
    })) || [];

  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev) => {
      const newFilters: SitesFiltersType = { ...prev, [key]: value };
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
      setFilters((prev) => {
        const newFilters: SitesFiltersType = { ...prev, [name]: value };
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
            placeholder={t("filters.search")}
            _placeholder={{ fontSize: "13px" }}
            name="search_key"
            onChange={handleTextInputChange}
          />
        </BaseField>
        <PermissionGuard permission="companies.view_list">
          <BaseField>
            <BaseSelect
              loading={isFetchingCompanies}
              options={[
                { label: t("filters.all_companies"), value: "" },
                ...companiesOptions,
              ]}
              placeholder={t("filters.company")}
              w="full"
              onValueChange={(e) => handleSelectChange(e, "company_id")}
            />
          </BaseField>
        </PermissionGuard>

        <BaseField>
          <BaseSelect
            options={[
              { label: t("filters.all_statuses"), value: "" },
              ...siteStatusOptions.map((opt) => ({
                label: t(`status.${opt.label.toLowerCase().replace(" ", "_")}`),
                value: opt.value?.toString(),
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
              { label: t("filters.all_types"), value: "" },
              ...siteTypeOptions.map((opt) => ({
                label: t(`type.${opt.label.toLowerCase().replace(" ", "_")}`),
                value: opt.value?.toString(),
              })),
            ]}
            placeholder={t("filters.site_type")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "site_type")}
          />
        </BaseField>
      </SimpleGrid>
    </FiltersContainer>
  );
}
