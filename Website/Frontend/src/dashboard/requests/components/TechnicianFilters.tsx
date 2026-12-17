import { Input, InputGroup, SimpleGrid, GridItem, Box } from "@chakra-ui/react";
import { LuSearch } from "react-icons/lu";
import { useTranslation } from "react-i18next";
import { useEffect, useState } from "react";
import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetDepartments } from "@/dashboard/users/hooks/departmentsQueries";
import { useUserQuery } from "@/dashboard/auth/hooks/auth.hooks";

interface TechnicianFiltersProps {
  filters: {
    search: string;
    department_id: string;
  };
  onFiltersChange: (filters: {
    search?: string;
    department_id?: string;
  }) => void;
  count: number;
  total: number;
  /** The work order's own department: technicians come from it and the filter is hidden (P1-32). */
  fixedDepartment?: boolean;
}

export default function TechnicianFilters({
  filters,
  onFiltersChange,
  count,
  total,
  fixedDepartment = false,
}: TechnicianFiltersProps) {
  const { t, i18n } = useTranslation("requests");
  const { data: departments, isLoading: isDepartmentsLoading } =
    useGetDepartments();
  const [searchValue, setSearchValue] = useState(filters.search);
  const language = (i18n.language || "en") as "ar" | "en";
  
  const { data: user } = useUserQuery();
  const viewDepartmentFilter = user?.data?.role !== "admin" || "supervisor";

  useEffect(() => {
    setSearchValue(filters.search);
  }, [filters.search]);

  useEffect(() => {
    if (searchValue === filters.search) return;
    const timer = setTimeout(() => {
      onFiltersChange({ search: searchValue });
    }, 500);

    return () => clearTimeout(timer);
  }, [searchValue]);

  const departmentOptions = [
    { label: t("corrective.assign.filters.all_departments"), value: "" },
    ...(departments?.map((dep) => ({
      label:
        typeof dep.name === "string"
          ? dep.name
          : (dep.name as Record<"ar" | "en", string>)[language] ||
            dep.name?.en ||
            dep.name?.ar,
      value: String(dep.id),
    })) || []),
  ];

  return (
    <Box w="full">
      <FiltersContainer count={count} total={total}>
        <SimpleGrid
          columns={{
            base: 1,
            md: 2,
            lg: 4,
          }}
          gap="4"
          alignItems="center">
          <GridItem colSpan={{ base: 1, md: 2 }}>
            <InputGroup startElement={<LuSearch />}>
              <Input
                placeholder={t("corrective.assign.filters.search_placeholder")}
                value={searchValue}
                onChange={(e) => setSearchValue(e.target.value)}
                variant="subtle"
                rounded="lg"
              />
            </InputGroup>
          </GridItem>
          {viewDepartmentFilter && !fixedDepartment && (
            <GridItem colSpan={{ base: 1, md: 2 }}>
              <BaseSelect
                options={departmentOptions || []}
                loading={isDepartmentsLoading}
                placeholder={t("corrective.assign.filters.department")}
                value={filters.department_id ? [filters.department_id] : [""]}
                onValueChange={(e) =>
                  onFiltersChange({ department_id: e.value[0] || "" })
                }
                rounded="lg"
              />
            </GridItem>
          )}
        </SimpleGrid>
      </FiltersContainer>
    </Box>
  );
}
