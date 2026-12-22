import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import {
  Input,
  InputGroup,
  SimpleGrid,
  type SelectValueChangeDetails,
} from "@chakra-ui/react";
import { useEffect, useState } from "react";
import type { AssetsFiltersType } from "../types/assets.types";
import { assetStatusOptions } from "../utils/assets.constants";
import { useGetAssetCategories } from "../hooks/assetsQueries";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { useParams, useSearchParams } from "react-router";
import { useTranslation } from "react-i18next";
import { LuSearch } from "react-icons/lu";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useGetProductionLines } from "../industrial/productionLines.hooks";
import { ASSET_DOMAIN } from "../industrial/industrial.types";

interface AssetsFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: AssetsFiltersType) => void;
  filters: AssetsFiltersType;
}
let timeout: ReturnType<typeof setTimeout> | null = null;
export default function AssetsFilters({
  count,
  total,
  onFiltersChange,
  filters,
}: AssetsFiltersProps) {
  const { t, i18n } = useTranslation("assets");
  const currentLang = i18n.language as "en" | "ar";
  const { id } = useParams();
  const { checkPermission } = usePermissions();

  const { data: sites, isFetching: isFetchingSites } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );
  const { data: companies, isFetching: isFetchingCompanies } = useGetAllCompanies(
    {},
    {
      enabled: checkPermission("companies.view_list"),
    },
  );

  const { data: categories, isFetching: isFetchingCategories } =
    useGetAssetCategories({ level: 1 });
  const { data: subCategories, isFetching: isFetchingSubCategories } =
    useGetAssetCategories({ level: 2 });
  const { data: types, isFetching: isFetchingTypes } = useGetAssetCategories({
    level: 3,
  });
  const [searchParams] = useSearchParams();
  // initialize filters from the URL so they survive a page reload
  const [_filters, setFilters] = useState<AssetsFiltersType>({
    search_key: searchParams.get("search_key") || "",
    status: searchParams.get("status") || "",
    category_id: searchParams.get("category_id") || "",
    sub_category_id: searchParams.get("sub_category_id") || "",
    type_id: searchParams.get("type_id") || "",
    site_id: id || searchParams.get("site_id") || "",
    company_id: searchParams.get("company_id") || "",
    asset_domain: searchParams.get("asset_domain") || "",
    production_line_id: searchParams.get("production_line_id") || "",
  });

  // V7 / CAFM Industrial (S1): lines of the chosen site, or of every site the user sees
  const industrialChosen = _filters.asset_domain === String(ASSET_DOMAIN.INDUSTRIAL);
  const { data: lines, isFetching: isFetchingLines } = useGetProductionLines(
    _filters.site_id || null,
    industrialChosen,
  );
  const linesOptions =
    lines?.data?.data.map((line) => ({
      label: (line.name?.[currentLang] || line.name?.en) + (line.code ? ` (${line.code})` : ""),
      value: line.id,
    })) || [];

  const sitesOptions =
    sites?.data?.data.map((site) => ({
      label: site.name?.[currentLang] || site.name?.en,
      value: site.id,
    })) || [];

  const companiesOptions =
    companies?.data?.data.map((company) => ({
      label: company.name,
      value: company.id,
    })) || [];
  const categoriesOptions =
    categories?.data?.data.map((category) => ({
      label: category.name?.[currentLang] || category.name?.en,
      value: category.id,
    })) || [];
  const subCategoriesOptions =
    subCategories?.data?.data.map((category) => ({
      label: category.name?.[currentLang] || category.name?.en,
      value: category.id,
    })) || [];
  const typesOptions =
    types?.data?.data.map((category) => ({
      label: category.name?.[currentLang] || category.name?.en,
      value: category.id,
    })) || [];

  const handleSelectChange = (e: SelectValueChangeDetails, key: string) => {
    const value = e.value[0];
    setFilters((prev) => {
      const newFilters: AssetsFiltersType = { ...prev, [key]: value };
      onFiltersChange(newFilters);
      return newFilters;
    });
  };

  const [searchKeyResetCount, setSearchKeyResetCount] = useState(0);

  const hasActiveFilters = Boolean(
    _filters.search_key ||
    _filters.status ||
    _filters.category_id ||
    _filters.sub_category_id ||
    _filters.type_id ||
    _filters.company_id ||
    _filters.asset_domain ||
    _filters.production_line_id ||
    (!id && _filters.site_id),
  );

  const handleResetFilters = () => {
    if (timeout) {
      clearTimeout(timeout);
    }
    const emptyFilters: AssetsFiltersType = {
      search_key: "",
      status: "",
      category_id: "",
      sub_category_id: "",
      type_id: "",
      site_id: id || "",
      company_id: "",
      technician: "",
      asset_domain: "",
      production_line_id: "",
    };
    setFilters(emptyFilters);
    onFiltersChange({ ...emptyFilters, page: 1 });
    // remount the uncontrolled search input so its text is cleared
    setSearchKeyResetCount((prev) => prev + 1);
  };

  const handleTextInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    if (timeout) {
      clearTimeout(timeout);
    }
    timeout = setTimeout(() => {
      setFilters((prev) => {
        const newFilters: AssetsFiltersType = { ...prev, [name]: value };
        onFiltersChange(newFilters);
        return newFilters;
      });
    }, 500);
  };

  useEffect(() => {
    if (filters) {
      setFilters((prev) => ({
        ...prev,
        status:
          filters.status === "active" ? "active" : Number(filters.status || ""),
      }));
    }
  }, [filters]);

  return (
    <FiltersContainer
      count={count}
      total={total}
      showReset
      resetDisabled={!hasActiveFilters}
      onReset={handleResetFilters}>
      <SimpleGrid
        columns={{ base: 1, md: 2, lg: 5 }}
        alignItems="center"
        gap="4">
        <BaseField>
          <InputGroup startElement={<LuSearch />}>
            <Input
              variant="subtle"
              placeholder={t("filters.search")}
              _placeholder={{ fontSize: "13px" }}
              key={searchKeyResetCount}
              name="search_key"
              defaultValue={_filters.search_key}
              onChange={handleTextInputChange}
            />
          </InputGroup>
        </BaseField>
        <BaseField>
          <BaseSelect
            options={[
              { label: t("filters.all_status"), value: "" },
              ...assetStatusOptions.map((opt) => ({
                ...opt,
                label: t(
                  `status.${opt.label.toLowerCase().replace(/ /g, "_")}`,
                ),
              })),
            ]}
            placeholder={t("filters.status")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "status")}
            value={[_filters.status ?? ""]}
          />
        </BaseField>
        <BaseField>
          <BaseSelect
            loading={isFetchingCategories}
            options={[
              { label: t("filters.all_category"), value: "" },
              ...categoriesOptions!,
            ]}
            placeholder={t("filters.category")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "category_id")}
            value={[_filters.category_id ?? ""]}
          />
        </BaseField>
        <BaseField>
          <BaseSelect
            loading={isFetchingSubCategories}
            options={[
              { label: t("filters.all_sub_category"), value: "" },
              ...subCategoriesOptions!,
            ]}
            placeholder={t("filters.sub_category")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "sub_category_id")}
            value={[_filters.sub_category_id ?? ""]}
          />
        </BaseField>
        <BaseField>
          <BaseSelect
            loading={isFetchingTypes}
            options={[
              { label: t("filters.all_type"), value: "" },
              ...typesOptions!,
            ]}
            placeholder={t("filters.type")}
            w="full"
            onValueChange={(e) => handleSelectChange(e, "type_id")}
            value={[_filters.type_id ?? ""]}
          />
        </BaseField>
        {/* V7 / CAFM Industrial (S1) */}
        <BaseField>
          <BaseSelect
            options={[
              { label: t("industrial.all_domains"), value: "" },
              { label: t("industrial.facility"), value: String(ASSET_DOMAIN.FACILITY) },
              { label: t("industrial.industrial"), value: String(ASSET_DOMAIN.INDUSTRIAL) },
            ]}
            placeholder={t("industrial.asset_domain")}
            w="full"
            onValueChange={(e) => {
              const value = e.value[0] ?? "";
              setFilters((prev) => {
                const newFilters: AssetsFiltersType = {
                  ...prev,
                  asset_domain: value,
                  production_line_id: value === String(ASSET_DOMAIN.INDUSTRIAL) ? prev.production_line_id : "",
                };
                onFiltersChange(newFilters);
                return newFilters;
              });
            }}
            value={[_filters.asset_domain ?? ""]}
          />
        </BaseField>
        {industrialChosen && (
          <BaseField>
            <BaseSelect
              loading={isFetchingLines}
              options={[{ label: t("industrial.all_lines"), value: "" }, ...linesOptions]}
              placeholder={t("industrial.line")}
              w="full"
              onValueChange={(e) => handleSelectChange(e, "production_line_id")}
              value={[_filters.production_line_id ?? ""]}
            />
          </BaseField>
        )}
        {!id && (
          <>
            <PermissionGuard permission="sites.view_list">
              <BaseField>
                <BaseSelect
                  loading={isFetchingSites}
                  options={[
                    { label: t("filters.all_site"), value: "" },
                    ...sitesOptions!,
                  ]}
                  placeholder={t("filters.site")}
                  w="full"
                  onValueChange={(e) => handleSelectChange(e, "site_id")}
                  value={[_filters.site_id ?? ""]}
                />
              </BaseField>
            </PermissionGuard>
            <BaseField>
              <BaseSelect
                loading={isFetchingCompanies}
                options={[
                  { label: t("filters.all_company"), value: "" },
                  ...companiesOptions!,
                ]}
                placeholder={t("filters.company")}
                w="full"
                onValueChange={(e) => handleSelectChange(e, "company_id")}
                value={[_filters.company_id ?? ""]}
              />
            </BaseField>
          </>
        )}
      </SimpleGrid>
    </FiltersContainer>
  );
}
