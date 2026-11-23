import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { HStack, type SelectValueChangeDetails } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import {
  companyIndustryOptions,
  companyTypeOptions,
} from "../utils/company.constants";
import { useState } from "react";

export interface CompanyFiltersType {
  search_key: string;
  type: string;
  industry: string;
}
interface CompanyFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: CompanyFiltersType) => void;
}
export default function CompaniesFilters({
  count,
  total,
  onFiltersChange,
}: CompanyFiltersProps) {
  const { t } = useTranslation("companies");
  const [_filters, setFilters] = useState<CompanyFiltersType>({
    search_key: "",
    type: "",
    industry: "",
  });
  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev) => {
      const newFilters: CompanyFiltersType = { ...prev, [key]: value };
      onFiltersChange(newFilters);
      return newFilters;
    });
  };
  return (
    <FiltersContainer count={count} total={total}>
      <HStack alignItems="center" wrap={{ base: "wrap", lg: "nowrap" }}>
        
        <BaseField>
          <BaseSelect
            options={[
              { label: (t(`types.0`)), value: " " },
              ...companyTypeOptions.map((option) => ({
                label: t(`types.${option.value}`),
                value: option.value,
              })),
            ]}
            placeholder={t("types.placeholder")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "type")}
          />
        </BaseField>

        <BaseField>
          <BaseSelect
            options={[
              { label: (t(`industries.0`)), value: " " },
              ...companyIndustryOptions.map((option) => ({
                label: t(`industries.${option.value}`),
                value: option.value,
              })),
            ]}
            placeholder={t("industries.placeholder")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "industry")}
          />
        </BaseField>
        
      </HStack>
    </FiltersContainer>
  );
}
