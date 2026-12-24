import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseSelect, {
  type BaseSelectOptionsType,
} from "@/core/components/ui/form/BaseSelect";
import { Box, GridItem, Input, InputGroup, SimpleGrid } from "@chakra-ui/react";
import { LuSearch } from "react-icons/lu";
import {
  usersRolesOptions,
  usersStatusesOptions,
} from "../utils/user.constants";
import type { UsersFiltersTypes } from "../types/users.types";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { useParams, useSearchParams } from "react-router";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

interface UsersFiltersProps {
  count: number;
  total: number | null;
  filters: UsersFiltersTypes;
  onFiltersChange: (filters: Partial<UsersFiltersTypes>) => void;
}

export default function UsersFilters({
  count,
  total,
  filters,
  onFiltersChange,
}: UsersFiltersProps) {
  const { id } = useParams();
  const [searchParams] = useSearchParams();
  const { t, i18n } = useTranslation("users");
  const userStatuses = useEnumOptions(usersStatusesOptions);
  const { checkPermission } = usePermissions();

  const { data } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const site = data?.data.data;

  const usersSitesOptions: BaseSelectOptionsType[] =
    site?.map((item) => ({
      label: item.name[i18n.language as "ar" | "en"],
      value: item.id,
    })) || [];

  const [searchValue, setSearchValue] = useState("");
  const [_filters, setFilters] = useState<UsersFiltersTypes>({
    search_key: "",
    role: "",
    status: "",
    site_id: "",
    page: 1,
    per_page: 10,
  });

  useEffect(() => {
    const timer = setTimeout(() => {
      onFiltersChange({ search_key: searchValue });
    }, 600);

    return () => clearTimeout(timer);
  }, [searchValue]);

  useEffect(() => {
    setFilters({
      search_key: searchParams.get("search_key") || "",
      role: searchParams.get("role") || "",
      status: Number(searchParams.get("status")) || "",
      site_id: searchParams.get("site_id") || "",
      page: Number(searchParams.get("page")) || 1,
      per_page: Number(searchParams.get("per_page")) || 10,
    });
  }, [searchParams]);

  const handleSelectChange = (
    key: "status" | "role" | "site_id",
    value: string,
  ) => {
    setFilters((prev) => ({
      ...prev,
      [key]: value,
    }));
    onFiltersChange({ [key]: value });
  };

  useEffect(() => {
    if (filters) {
      setFilters((prev) => ({
        ...prev,
        status: Number(filters.status || ""),
        site_id: filters.site_id || "",
        role: filters.role || "",
      }));
    }
  }, [filters]);

  return (
    <Box w="full">
      <FiltersContainer count={count} total={total!}>
        <SimpleGrid
          columns={{
            base: 1,
            md: 2,
            lg: 5,
          }}
          gap="4"
          alignItems="center">
          {/* search filter */}
          <GridItem colSpan={2}>
            <InputGroup startElement={<LuSearch />}>
              <Input
                placeholder={t("filters.search_placeholder")}
                rounded="lg"
                variant="subtle"
                value={searchValue}
                name="search_key"
                onChange={(e) => setSearchValue(e.target.value)}
              />
            </InputGroup>
          </GridItem>

          {/* roles filter */}
          <GridItem>
            <BaseSelect
              rounded="lg"
              placeholder={t("filters.role")}
              options={[
                { label: t("filters.all_roles"), value: "" },
                ...usersRolesOptions,
              ]}
              value={[_filters.role ?? ""]}
              onValueChange={(e) => onFiltersChange({ role: e.value[0] })}
            />
          </GridItem>

          {/* status filter */}
          <GridItem>
            <BaseSelect
              rounded="lg"
              placeholder={t("filters.status")}
              options={[
                { label: t("filters.all_statuses"), value: "" },
                ...userStatuses,
              ]}
              onValueChange={(e) =>
                handleSelectChange("status", e.value[0] ?? "")
              }
              value={[_filters.status ?? ""]}
            />
          </GridItem>

          {/* sites filter */}
          {!id && (
            <GridItem>
              <BaseSelect
                options={[
                  { label: t("filters.all_sites"), value: "" },
                  ...usersSitesOptions,
                ]}
                rounded="lg"
                placeholder={t("filters.site")}
                onValueChange={(e) =>
                  handleSelectChange("site_id", e.value[0] ?? "")
                }
                value={[Number(_filters.site_id)]}
              />
            </GridItem>
          )}
        </SimpleGrid>
      </FiltersContainer>
    </Box>
  );
}
