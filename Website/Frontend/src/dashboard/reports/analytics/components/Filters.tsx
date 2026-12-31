import BaseSelect from "@/core/components/ui/form/BaseSelect";
import type {
  AnalyticsDepartment,
  AnalyticsFilters,
} from "../types/analytics.types";
import {
  Box,
  Button,
  Grid,
  GridItem,
  HStack,
  Icon,
  Text,
} from "@chakra-ui/react";
import { useMemo } from "react";
import { useTranslation } from "react-i18next";
import { LuBuilding, LuFilter } from "react-icons/lu";
import DateRangeFilter from "../../dashboard/components/DateRangeFilter";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

interface FiltersProps {
  filters?: AnalyticsFilters;
  isFetching?: boolean;
  companyId?: number;
  siteId?: number;
  departmentId?: number;
  workOrderType?: number;
  startDate?: string;
  endDate?: string;
  /** departments of the selected site (filtered by site_id) */
  departments?: AnalyticsDepartment[];
  isFetchingDepartments?: boolean;
  onChangeCompany: (value?: number) => void;
  onChangeSite: (value?: number) => void;
  onChangeDepartment?: (value?: number) => void;
  onChangeWorkOrderType?: (value?: number) => void;
  onDateChange: (startDate: string, endDate: string) => void;
  onClearFilters: () => void;
}

export default function Filters({
  filters,
  isFetching,
  companyId,
  siteId,
  departmentId,
  workOrderType,
  startDate,
  endDate,
  departments,
  isFetchingDepartments,
  onChangeCompany,
  onChangeSite,
  onChangeDepartment,
  onChangeWorkOrderType,
  onDateChange,
  onClearFilters,
}: FiltersProps) {
  const { i18n, t } = useTranslation();

  const companiesOptions = useMemo(
    () =>
      filters?.available_companies.map((company) => ({
        label: company.name,
        value: String(company.id),
        icon: <Icon as={LuBuilding} size="xs" />,
      })) ?? [],
    [filters?.available_companies],
  );

  const sitesOptions = useMemo(
    () =>
      filters?.available_sites
        .filter((site) => !companyId || site.company_id === companyId)
        .map((site) => ({
          label: i18n.language.startsWith("ar") ? site.name.ar : site.name.en,
          value: String(site.id),
        })) ?? [],
    [filters?.available_sites, companyId, i18n.language],
  );

  const departmentsOptions = useMemo(
    () =>
      departments?.map((department) => ({
        label:
          typeof department.name === "string"
            ? department.name
            : (department.name as Record<"ar" | "en", string>)[
                i18n.language.startsWith("ar") ? "ar" : "en"
              ],
        value: String(department.id),
      })) ?? [],
    [departments, i18n.language],
  );

  const workOrderTypeOptions = useMemo(
    () => [
      {
        label: t("reports_analytics.filters.work_order_types.corrective"),
        value: "2",
      },
      {
        label: t("reports_analytics.filters.work_order_types.ppm"),
        value: "1",
      },
    ],
    [t],
  );

  return (
    <Box
      bg="white"
      p="4"
      borderRadius={"lg"}
      justifyContent={"center"}
      shadow={"sm"}
      my="3">
      <HStack
        justifyContent={"space-between"}
        gap={8}
        alignItems="start"
        flexDirection={{ base: "column", lg: "row" }}>
        <Box w="full">
          {/* <HStack align={"center"} flexWrap={{ base: "wrap", lg: "nowrap" }}> */}
          <Grid
            templateColumns={{
              base: "repeat(1, 1fr)",
              md: "repeat(2, 1fr)",
              lg: "repeat(3, 1fr)",
              "2xl": "repeat(5, 1fr)",
            }}
            gap={2}
            alignItems="center">
            <GridItem colSpan={1}>
              <HStack>
                <Icon as={LuFilter} size="md" color="gray.600" />
                <Text>{t("reports_analytics.filters.title")}</Text>
              </HStack>
            </GridItem>
            <GridItem>
              {/* date range filter  */}
              <DateRangeFilter
                startDate={startDate}
                endDate={endDate}
                onApply={(range) => {
                  onDateChange(range.startDate, range.endDate);
                }}
                onReset={() => {
                  onDateChange("", "");
                }}
              />
            </GridItem>
            {/* company filter: only the super admin is given companies to choose from */}
            {companiesOptions.length > 0 && (
              <GridItem>
                <BaseSelect
                  loading={isFetching}
                  variant="subtle"
                  size="sm"
                  value={companyId ? [String(companyId)] : [""]}
                  onValueChange={(event) => {
                    const selectedValue = event.value[0];
                    const nextCompanyId = selectedValue
                      ? Number(selectedValue)
                      : undefined;
                    onChangeCompany(nextCompanyId);
                    onChangeSite(undefined);
                  }}
                  placeholder={t("reports_analytics.filters.all_companies")}
                  options={[
                    {
                      label: t("reports_analytics.filters.all_companies"),
                      value: "",
                      icon: <Icon as={LuBuilding} size="xs" />,
                    },
                    ...(companiesOptions ?? []),
                  ]}
                />
              </GridItem>
            )}
            {/* site filter */}
            <PermissionGuard permission="sites.view_list">
              <GridItem>
                <BaseSelect
                  loading={isFetching}
                  variant="subtle"
                  size="sm"
                  value={siteId ? [String(siteId)] : [""]}
                  onValueChange={(event) => {
                    const selectedValue = event.value[0];
                    onChangeSite(
                      selectedValue ? Number(selectedValue) : undefined,
                    );
                  }}
                  placeholder={t(
                    "reports_analytics.filters.all_assigned_sites",
                  )}
                  options={[
                    {
                      label: t("reports_analytics.filters.all_assigned_sites"),
                      value: "",
                    },
                    ...sitesOptions,
                  ]}
                />
              </GridItem>
            </PermissionGuard>
            {/* Department  filter */}
            {/* Department filter (P1-31, contract C3): the analytics query already takes
                department_id; it was hidden behind an empty permission name. */}
            <PermissionGuard permission="analytics.view">
              <GridItem>
                <BaseSelect
                  loading={isFetching || isFetchingDepartments}
                  variant="subtle"
                  size="sm"
                  value={departmentId ? [String(departmentId)] : [""]}
                  disabled={!siteId}
                  onValueChange={(event) => {
                    const selectedValue = event.value[0];
                    onChangeDepartment?.(
                      selectedValue ? Number(selectedValue) : undefined,
                    );
                  }}
                  placeholder={t("reports_analytics.filters.all_departments")}
                  options={[
                    {
                      label: t("reports_analytics.filters.all_departments"),
                      value: "",
                    },
                    ...departmentsOptions,
                  ]}
                />
              </GridItem>
            </PermissionGuard>

            {/* Work Order Type filter */}
            <GridItem>
              <BaseSelect
                loading={isFetching}
                variant="subtle"
                size="sm"
                value={workOrderType ? [String(workOrderType)] : [""]}
                onValueChange={(event) => {
                  const selectedValue = event.value[0];
                  onChangeWorkOrderType?.(
                    selectedValue ? Number(selectedValue) : undefined,
                  );
                }}
                placeholder={t("reports_analytics.filters.all_work_orders")}
                options={[
                  {
                    label: t("reports_analytics.filters.all_work_orders"),
                    value: "",
                  },
                  ...workOrderTypeOptions,
                ]}
              />
            </GridItem>
          </Grid>
        </Box>
        <Button
          variant="outline"
          onClick={onClearFilters}
          disabled={
            !companyId &&
            !siteId &&
            !departmentId &&
            !workOrderType &&
            !startDate &&
            !endDate
          }>
          {t("reports_analytics.actions.clear_all")}
        </Button>
      </HStack>
    </Box>
  );
}
