import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  Input,
  InputGroup,
  SimpleGrid,
  type SelectValueChangeDetails,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useEffect, useState } from "react";
import type {
  WorkPermitFiltersProps,
  WorkPermitFiltersType,
} from "../types/safety.types";
import { LuSearch } from "react-icons/lu";
import { permitTypeOptions, safetyCategoryOptions } from "../utils/saftey.constants";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useParams } from "react-router-dom";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

let timeout: ReturnType<typeof setTimeout> | null = null;

export default function WorkPermitFilters({
  count,
  total,
  onFiltersChange,
}: WorkPermitFiltersProps) {
  const { id } = useParams();
  const { t, i18n } = useTranslation("safety");
  const categories = useEnumOptions(safetyCategoryOptions);
  const permitTypes = useEnumOptions(permitTypeOptions);
  const currentLang = i18n.language as "en" | "ar";
  const { checkPermission } = usePermissions();

  const { data: sites, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const sitesOptions = [
    { label: t("work_permit.filters.all_sites"), value: "" },
    ...(sites?.data?.data?.map((site) => ({
      label: site.name?.[currentLang] || site.name?.en || "",
      value: site.id.toString(),
    })) || []),
  ];

  const [filters, setFilters] = useState<WorkPermitFiltersType>({
    search_key: "",
    category: "",
    work_type: "",
    site_id: "",
  });

  //  Dropdown category
  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev) => ({ ...prev, [key]: value }));
  };
  //  input search
  const handleTextInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    if (timeout) {
      clearTimeout(timeout);
    }
    timeout = setTimeout(() => {
      setFilters((prev) => ({ ...prev, [name]: value }));
    }, 500);
  };
  useEffect(() => {
    onFiltersChange(filters);
  }, [filters]);
  return (
    <FiltersContainer count={count} total={total}>
      <SimpleGrid
        columns={{ base: 1, md: 2, lg: id ? 3 : 4 }}
        alignItems="center"
        gap="4">
        <BaseField>
          <InputGroup startElement={<LuSearch />}>
            <Input
              placeholder={t("work_permit.filters.search")}
              name="search_key"
              value={filters.search_key}
              onChange={(e) => {
                const { name, value } = e.target;
                setFilters((prev) => ({ ...prev, [name]: value }));
                handleTextInputChange(e);
              }}
            />
          </InputGroup>
        </BaseField>
        <BaseField>
          <BaseSelect
            value={[String(filters.work_type)]}
            options={[
              { label: t("work_permit.permit_type.all"), value: "" },
              ...permitTypes.map((option) => ({
                label: option.label,
                value: String(option.value),
              })),
            ]}
            placeholder={t("work_permit.permit_type.filter")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "work_type")}
          />
        </BaseField>
        <BaseField>
          <BaseSelect
            value={[String(filters.category)]}
            options={[
              { label: t("work_permit.filters.all_categories"), value: "" },
              ...categories.map((option) => ({
                label: option.label,
                value: String(option.value),
              })),
            ]}
            placeholder={t("work_permit.filters.category")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "category")}
          />
        </BaseField>
        <PermissionGuard permission="sites.view_list">
          {!id && (
            <BaseField>
              <BaseSelect
                loading={isFetchingSites}
                value={[filters.site_id || ""]}
                options={sitesOptions}
                placeholder={t("work_permit.filters.site")}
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
