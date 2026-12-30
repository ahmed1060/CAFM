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
import type {
  ChecklistFiltersProps,
  ChecklistFiltersType,
} from "../types/ppms.types";
import {
  useGetAssetCategories,
  useGetAllAssets,
} from "@/dashboard/assets/hooks/assetsQueries";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";

let timeout: ReturnType<typeof setTimeout> | null = null;

export default function ChecklistFilters({
  count,
  total,
  onFiltersChange,
}: ChecklistFiltersProps) {
  const { t, i18n } = useTranslation("ppms");
  const currentLang = i18n.language as "en" | "ar";
  const { user } = useAuth();
  const siteId = user?.data?.current_site_id || "";

  const { data: categories, isFetching: isFetchingCategories } =
    useGetAssetCategories({});

  const { data: assets, isFetching: assetsLoading } = useGetAllAssets({
    site_id: siteId || "",
  });

  const [filters, setFilters] = useState<ChecklistFiltersType>({
    search_key: "",
    category_id: "",
    asset_id: "",
  });

  const categoriesOptions =
    categories?.data?.data.map((cat) => ({
      label: cat.name[currentLang],
      value: cat.id.toString(),
    })) || [];

  const assetOptions =
    assets?.data?.data.map((asset) => ({
      label: asset.name[currentLang],
      value: asset.id.toString(),
    })) || [];

  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev: ChecklistFiltersType) => {
      const newFilters: ChecklistFiltersType = { ...prev, [key]: value };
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
      setFilters((prev: ChecklistFiltersType) => {
        const newFilters: ChecklistFiltersType = { ...prev, [name]: value };
        onFiltersChange(newFilters);
        return newFilters;
      });
    }, 500);
  };

  return (
    <FiltersContainer count={count} total={total}>
      <SimpleGrid
        columns={{ base: 1, md: 2, lg: 3 }}
        alignItems="center"
        gap="4">
        <BaseField>
          <Input
            variant="subtle"
            placeholder={t("filters.search_checklists")}
            name="search_key"
            value={filters.search_key}
            onChange={(e) => {
              const { name, value } = e.target;
              setFilters((prev) => ({ ...prev, [name]: value }));
              handleTextInputChange(e);
            }}
          />
        </BaseField>
        {/* select category */}
        <BaseField>
          <BaseSelect
            loading={isFetchingCategories}
            value={[filters.category_id]}
            options={[
              { label: t("filters.all_categories"), value: "" },
              ...categoriesOptions,
            ]}
            placeholder={t("filters.category")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "category_id")}
          />
        </BaseField>
        {/* select Asset */}
        <BaseField>
          <BaseSelect
            loading={assetsLoading}
            value={[filters.asset_id]}
            options={[{ label: t("filters.any_asset"), value: "" }, ...assetOptions]}
            placeholder={t("filters.select_asset")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "asset_id")}
          />
        </BaseField>
      </SimpleGrid>
    </FiltersContainer>
  );
}
