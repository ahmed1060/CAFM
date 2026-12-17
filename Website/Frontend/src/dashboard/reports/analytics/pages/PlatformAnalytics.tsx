import TopBar from "@/core/components/layout/pages/Topbar";
import { Container, HStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import Filters from "../components/Filters";
import PerformanceCart from "../components/charts/PerformanceCart";
import LastperiodOverview from "../components/LastPeriodOverview";
import AttachedChartsGrid from "../components/charts/AttachedChartsGrid";
import DepartmentTable from "../components/DepartmentTable";
import TechnicianTable from "../components/TechnicianTable";
import {
  useGetAnalytics,
  type AnalyticsFiltersParams,
} from "../hooks/analyticsQueries";
import { useSearchParams } from "react-router";

export default function PlatformAnalytics() {
  const { t } = useTranslation();
  const [searchParams, setSearchParams] = useSearchParams();

  const [filters, setFilters] = useState<AnalyticsFiltersParams>(() => ({
    company_id: Number(searchParams.get("company_id")) || undefined,
    site_id: Number(searchParams.get("site_id")) || undefined,
    department_id: Number(searchParams.get("department_id")) || undefined,
    work_order_type: Number(searchParams.get("work_order_type")) || undefined,
    start_date: searchParams.get("start_date") || undefined,
    end_date: searchParams.get("end_date") || undefined,
  }));

  const updateFilters = (updates: Partial<AnalyticsFiltersParams>) => {
    setFilters((prev) => ({ ...prev, ...updates }));
  };

  const clearFilters = () => {
    setFilters({});
  };

  useEffect(() => {
    const queryParams = new URLSearchParams();
    Object.entries(filters).forEach(([key, value]) => {
      if (value !== undefined && value !== "") {
        queryParams.set(key, String(value));
      }
    });
    setSearchParams(queryParams, { replace: true });
  }, [filters, setSearchParams]);

  const { data: analyticsFiltersData } = useGetAnalytics({});

  // departments are scoped to the selected site
  const { data: siteFiltersData, isFetching: isFetchingDepartments } =
    useGetAnalytics(
      { site_id: filters.site_id },
      { enabled: !!filters.site_id },
    );

  const { data: analyticsData, isFetching: isFetchingAnalytics } =
    useGetAnalytics(filters);

  return (
    <Container fluid pb={10}>
      <TopBar
        title={t("reports_analytics.title")}
        description={t("reports_analytics.description")}></TopBar>

      <Filters
        filters={analyticsFiltersData?.filters ?? analyticsData?.filters}
        isFetching={isFetchingAnalytics}
        companyId={filters.company_id}
        siteId={filters.site_id}
        departmentId={filters.department_id}
        workOrderType={filters.work_order_type}
        startDate={filters.start_date}
        endDate={filters.end_date}
        departments={
          filters.site_id
            ? siteFiltersData?.filters?.available_departments
            : undefined
        }
        isFetchingDepartments={isFetchingDepartments}
        onChangeCompany={(companyId) => {
          updateFilters({
            company_id: companyId,
            site_id: undefined,
            department_id: undefined,
          });
        }}
        onChangeSite={(siteId) => {
          updateFilters({ site_id: siteId, department_id: undefined });
        }}
        onChangeDepartment={(departmentId) => {
          updateFilters({ department_id: departmentId });
        }}
        onChangeWorkOrderType={(workOrderType) => {
          updateFilters({ work_order_type: workOrderType });
        }}
        onDateChange={(startDate, endDate) => {
          updateFilters({
            start_date: startDate || undefined,
            end_date: endDate || undefined,
          });
        }}
        onClearFilters={clearFilters}
      />

      <LastperiodOverview kpis={analyticsData?.kpis} />
      <PerformanceCart trends={analyticsData?.monthly_performance_trends} />
      <AttachedChartsGrid
        siteComparison={analyticsData?.site_comparison}
        priorityDistribution={analyticsData?.priority_distribution}
        resolutionTimeDistribution={analyticsData?.resolution_time_distribution}
      />
      <HStack
        mt={4}
        gap={4}
        w="full"
        wrap={{ base: "wrap", lg: "nowrap" }}
        alignItems={"start"}>
        <DepartmentTable
          departmentPerformance={analyticsData?.department_performance}
        />
        <TechnicianTable
          topTechnicianPerformance={analyticsData?.top_technician_performance}
        />
      </HStack>
    </Container>
  );
}
