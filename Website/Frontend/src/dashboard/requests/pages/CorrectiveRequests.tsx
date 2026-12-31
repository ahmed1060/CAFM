import { useLocation, useNavigate, useSearchParams } from "react-router";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import {
  useGetCorrectiveRequests,
  useGetBuildings,
  useGetFloors,
  useGetUnits,
  useGetUnitsByBuilding,
} from "../hooks/requestsQueries";
import {
  Container,
  VStack,
  HStack,
  Box,
  Button,
  Icon,
  Text,
} from "@chakra-ui/react";
import { LuPlus, LuRotateCcw } from "react-icons/lu";
import TopBar from "@/core/components/layout/pages/Topbar";
import CorrectiveRequestTable from "../components/CorrectiveRequestTable";
import { filterButtons } from "../utils/requests.constants";
import { usePermissions } from "@/core/hooks/usePermissions";
import DateRangeFilter from "@/dashboard/reports/dashboard/components/DateRangeFilter";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useGetDepartments } from "@/dashboard/users/hooks/departmentsQueries";
import { useUserQuery } from "@/dashboard/auth/hooks/auth.hooks";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

export default function CorrectiveRequests() {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("requests");
  const { data: user } = useUserQuery();
  const viewDepartmentFilter = user?.data?.role !== "admin" || "supervisor";

  const currentLang = i18n.language;
  const navigate = useNavigate();

  const [filtersParams, setFiltersParams] = useSearchParams();
  const location = useLocation();

  const stateFilters = location.state?.filters;

  const currentPath = location.pathname.split("/").pop();

  const activeBtn = filterButtons.find((btn) => btn.path === currentPath);

  const activeStatus = activeBtn?.value ?? 1;

  const [params, setParams] = useState({
    page: Number(filtersParams.get("page")) || 1,
    per_page: Number(filtersParams.get("per_page")) || 10,
    status: activeStatus,
    start_date: stateFilters?.start_date || "",
    end_date: stateFilters?.end_date || "",
    site_id: "",
    building_id: "",
    floor_id: "",
    unit_id: "",
    department_id: "",
  });

  const hasActiveFilters = Boolean(
    params.site_id ||
    params.building_id ||
    params.floor_id ||
    params.unit_id ||
    params.department_id ||
    params.start_date ||
    params.end_date,
  );

  const handleClearFilters = () => {
    setParams((prev) => ({
      ...prev,
      site_id: "",
      building_id: "",
      floor_id: "",
      unit_id: "",
      department_id: "",
      start_date: "",
      end_date: "",
      page: 1,
    }));
  };

  useEffect(() => {
    setParams((prev) => ({
      ...prev,
      status: activeStatus,
      page: 1,
    }));
  }, [activeStatus]);

  useEffect(() => {
    const queryParams = new URLSearchParams();

    Object.entries(params).forEach(([key, value]) => {
      if (
        value &&
        key !== "site_id" &&
        key !== "building_id" &&
        key !== "floor_id" &&
        key !== "unit_id" &&
        key !== "department_id"
      ) {
        queryParams.set(key, String(value));
      }
    });

    setFiltersParams(queryParams, {
      replace: true,
    });
  }, [params, setFiltersParams]);

  const { data: requestsResponse, isLoading } =
    useGetCorrectiveRequests(params);

  const { data: sites, isLoading: sitesLoading } = useGetAllSites(
    {},
    {
      enabled: checkPermission("sites.view_list"),
    },
  );

  const { data: buildings, isLoading: buildingsLoading } = useGetBuildings({
    site_id: params.site_id,
  });

  const { data: floors, isLoading: floorsLoading } = useGetFloors(
    params.building_id,
  );

  const { data: unitsByFloor, isLoading: unitsByFloorLoading } = useGetUnits(
    params.floor_id,
    { enabled: !!params.floor_id },
  );

  const { data: unitsByBuilding, isLoading: unitsByBuildingLoading } =
    useGetUnitsByBuilding(params.building_id, {
      enabled: !params.floor_id && !!params.building_id,
    });

  const { data: departments, isLoading: departmentsLoading } =
    useGetDepartments({
      enabled: checkPermission("departments.view_list"),
    });

  const rawUnitsData = params.floor_id
    ? unitsByFloor?.data?.data
    : unitsByBuilding?.data?.data;

  const unitsLoading = params.floor_id
    ? unitsByFloorLoading
    : unitsByBuildingLoading;

  const departmentOptions =
    departments?.map((department) => ({
      label:
        department.name?.[currentLang as "en" | "ar"] || department.name?.en,
      value: String(department.id),
    })) || [];

  const sitesOptions =
    sites?.data?.data.map((site) => ({
      label: site.name?.[currentLang as "en" | "ar"] || site.name?.en,
      value: String(site.id),
    })) || [];

  const buildingsOptions =
    buildings?.data?.data?.map((b: any) => ({
      label:
        (typeof b.name === "object"
          ? b.name?.[currentLang] || b.name?.en
          : b.name) || t("corrective.details.not_available"),
      value: String(b.id),
    })) || [];

  const floorsOptions =
    floors?.data?.data?.map((f: any) => ({
      label:
        (typeof f.name === "object"
          ? f.name?.[currentLang] || f.name?.en
          : f.name) || t("corrective.details.not_available"),
      value: String(f.id),
    })) || [];

  const unitsOptions =
    rawUnitsData?.map((u: any) => ({
      label:
        (typeof u.name === "object"
          ? u.name?.[currentLang] || u.name?.en
          : u.name) ||
        u.unit_name ||
        t("corrective.details.not_available"),
      value: String(u.id),
    })) || [];

  const requestsData = requestsResponse?.data?.data || [];

  const totalItems = requestsResponse?.data?.meta?.total || 0;

  const handlePageChange = (page: number) => {
    setParams((prev) => ({
      ...prev,
      page,
    }));
  };

  const handlePageSizeChange = (pageSize: string) => {
    setParams((prev) => ({
      ...prev,
      per_page: Number(pageSize),
      page: 1,
    }));
  };

  const handleStatusChange = (btn: (typeof filterButtons)[0]) => {
    navigate(`/corrective-requests/${btn.path}`, {
      state: {
        filters: {
          start_date: params.start_date,
          end_date: params.end_date,
        },
      },
    });
  };

  const handleSearch = (searchText: string) => {
    setParams((prev) => ({
      ...prev,
      page: 1,
      search_key: searchText,
    }));
  };

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("corrective.header.title")}
          description={t("corrective.header.description")}
          props={{
            flexDir: {
              base: "column",
              md: "row",
            },
          }}>
          {checkPermission("corrective_requests.create") && (
            <Button
              size={"sm"}
              onClick={() => navigate("/corrective-requests/create")}>
              <Icon as={LuPlus} />
              <Text>{t("corrective.filters.new_work_order")}</Text>
            </Button>
          )}
        </TopBar>

        {/* status tabs */}
        <HStack
          as="nav"
          borderBottom="1px solid"
          borderColor="gray.200"
          gap={0}
          overflow="auto">
          {filterButtons.map((btn) => {
            const isActive = currentPath === btn.path;

            return (
              <Box
                cursor="pointer"
                minW={{
                  base: "80px",
                  md: "100px",
                  lg: "120px",
                }}
                key={btn.value}
                as="button"
                flexShrink={{ base: 0, md: 1 }}
                whiteSpace={{ base: "nowrap", md: "normal" }}
                onClick={() => handleStatusChange(btn)}
                px={6}
                py={3}
                fontSize={{
                  base: "10px",
                  md: "xs",
                  lg: "14px",
                }}
                fontWeight="medium"
                color={isActive ? "brand.700" : "gray.600"}
                borderBottom="2px solid"
                borderColor={isActive ? "brand.600" : "transparent"}
                _hover={{
                  color: "brand.700",
                }}
                transition="all 0.2s"
                textAlign="center">
                {t(`corrective.filters.${btn.label}`)}
              </Box>
            );
          })}
        </HStack>

        {/* filters */}
        <BaseCard
          title={
            <HStack justify="space-between" align="center" w="full">
              <Text fontSize="md" fontWeight="bold">
                {t("corrective.filters.filters")}
              </Text>
              {hasActiveFilters && (
                <Button
                  variant="ghost"
                  colorPalette="red"
                  size="xs"
                  onClick={handleClearFilters}>
                  <Icon>
                    <LuRotateCcw />
                  </Icon>
                  {t("corrective.filters.clear_filters")}
                </Button>
              )}
            </HStack>
          }>
          <HStack wrap={{ base: "wrap", md: "nowrap" }}>
            {/* Date filter */}

            <DateRangeFilter
              onApply={(dateRange) => {
                setParams((prev) => ({
                  ...prev,
                  start_date: dateRange.startDate,
                  end_date: dateRange.endDate,
                  page: 1,
                }));
              }}
              onReset={() => {
                setParams((prev) => ({
                  ...prev,
                  start_date: "",
                  end_date: "",
                  page: 1,
                }));
              }}
            />

            {/* department filter */}
            <PermissionGuard permission={"departments.view_list"}>
              {viewDepartmentFilter && (
                <BaseSelect
                  loading={departmentsLoading}
                  options={[
                    {
                      label: t("corrective.filters.all_departments"),
                      value: "",
                    },
                    ...departmentOptions,
                  ]}
                  placeholder={t("corrective.filters.all_departments")}
                  value={params.department_id ? [params.department_id] : []}
                  onValueChange={(e) => {
                    setParams((prev) => ({
                      ...prev,
                      department_id: e.value[0] || "",
                      page: 1,
                    }));
                  }}
                  rounded="lg"
                  w="100%"
                  size="sm"
                />
              )}
            </PermissionGuard>

            {/* filter by site */}
            <PermissionGuard permission="sites.view_list">
              <BaseSelect
                loading={sitesLoading}
                options={[
                  { label: t("corrective.filters.all_sites"), value: "" },
                  ...sitesOptions,
                ]}
                placeholder={t("corrective.filters.all_sites")}
                value={params.site_id ? [params.site_id] : []}
                onValueChange={(e) => {
                  setParams((prev) => ({
                    ...prev,
                    site_id: e.value[0] || "",
                    building_id: "",
                    floor_id: "",
                    unit_id: "",
                    page: 1,
                  }));
                }}
                rounded="lg"
                w="100%"
                size="sm"
              />
            </PermissionGuard>

            {/* filter by building */}
            <BaseSelect
              loading={buildingsLoading}
              options={[
                { label: t("corrective.filters.all_buildings"), value: "" },
                ...buildingsOptions,
              ]}
              placeholder={t("corrective.filters.all_buildings")}
              value={params.building_id ? [params.building_id] : []}
              onValueChange={(e) => {
                setParams((prev) => ({
                  ...prev,
                  building_id: e.value[0] || "",
                  floor_id: "",
                  unit_id: "",
                  page: 1,
                }));
              }}
              rounded="lg"
              w="100%"
              size="sm"
              disabled={!params.site_id}
            />

            {/* filter by floor */}
            <BaseSelect
              loading={floorsLoading}
              options={[
                { label: t("corrective.filters.all_floors"), value: "" },
                ...floorsOptions,
              ]}
              placeholder={t("corrective.filters.all_floors")}
              value={params.floor_id ? [params.floor_id] : []}
              onValueChange={(e) => {
                setParams((prev) => ({
                  ...prev,
                  floor_id: e.value[0] || "",
                  unit_id: "",
                  page: 1,
                }));
              }}
              rounded="lg"
              w="100%"
              size="sm"
              disabled={!params.building_id}
            />

            {/* filter by unit */}
            <BaseSelect
              loading={unitsLoading}
              options={[
                { label: t("corrective.filters.all_units"), value: "" },
                ...unitsOptions,
              ]}
              placeholder={t("corrective.filters.all_units")}
              value={params.unit_id ? [params.unit_id] : []}
              onValueChange={(e) => {
                setParams((prev) => ({
                  ...prev,
                  unit_id: e.value[0] || "",
                  page: 1,
                }));
              }}
              rounded="lg"
              w="100%"
              size="sm"
              disabled={!params.building_id}
            />
          </HStack>
        </BaseCard>

        {/* table */}
        <CorrectiveRequestTable
          items={requestsData}
          isLoading={isLoading}
          total={totalItems}
          page={params.page}
          status={params.status}
          pageSize={params.per_page}
          onPageChange={handlePageChange}
          onPageSizeChange={handlePageSizeChange}
          onSearch={(e) => handleSearch(e)}
        />
      </VStack>
    </Container>
  );
}
