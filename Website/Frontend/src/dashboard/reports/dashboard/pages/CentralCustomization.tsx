import TopBar from "@/core/components/layout/pages/Topbar";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { Container, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import DashboardOverview from "../components/DashboardOverview";
import ChartsOverview from "../components/Charts/ChartsOverview";
import RequestsTable from "../components/RequestsTable";
import { SlLocationPin } from "react-icons/sl";
import { useGetDashboard } from "../hooks/dashboardQueries";
import { useTranslation } from "react-i18next";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useSearchParams } from "react-router";
import DateRangeFilter from "../components/DateRangeFilter";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

export default function CentralCustomization() {
  const { t, i18n } = useTranslation();
  const [searchParams, setSearchParams] = useSearchParams();

  const [companyId, setCompanyId] = useState<number | undefined>(
    () => Number(searchParams.get("company_id")) || undefined,
  );
  const [siteId, setSiteId] = useState<number | undefined>(
    () => Number(searchParams.get("site_id")) || undefined,
  );
  const [datePreset, setDatePreset] = useState<string | undefined>(
    () => searchParams.get("date_preset") || undefined,
  );

  const [customRange, setCustomRange] = useState({
    start_date: searchParams.get("start_date") || "",
    end_date: searchParams.get("end_date") || "",
  });
  const { data: dashboardFiltersData, isFetching: isFetchingFilters } =
    useGetDashboard({});

  const {
    data: dashboardData,
    isFetching: isFetchingDashboard,
    isLoading: isLoadingDashboard,
  } = useGetDashboard({
    company_id: companyId,
    site_id: siteId,
    date_preset: datePreset,
    start_date: customRange.start_date || undefined,
    end_date: customRange.end_date || undefined,
  });

  const companiesOptions = [
    ...(
      dashboardFiltersData?.filters?.available_companies ??
      dashboardData?.filters?.available_companies ??
      []
    ).map((company) => ({
      label: company.name,
      value: String(company.id),
    })),
  ];

  const sitesOptions = [
    ...(
      dashboardFiltersData?.filters?.available_sites ??
      dashboardData?.filters?.available_sites ??
      []
    )
      .filter((site) => !companyId || site.company_id === companyId)
      .map((site) => ({
        label: i18n.language.startsWith("ar") ? site.name.ar : site.name.en,
        value: String(site.id),
      })),
  ];

  const selectedCompanyValue = companyId ? [String(companyId)] : [""];
  const selectedSiteValue = siteId ? [String(siteId)] : [""];

  useEffect(() => {
    const queryParams = new URLSearchParams();
    if (companyId) queryParams.set("company_id", String(companyId));
    if (siteId) queryParams.set("site_id", String(siteId));
    if (datePreset) queryParams.set("date_preset", String(datePreset));
    if (customRange.start_date)
      queryParams.set("start_date", customRange.start_date);
    if (customRange.end_date) queryParams.set("end_date", customRange.end_date);
    setSearchParams(queryParams, { replace: true });
  }, [companyId, siteId, datePreset, customRange, setSearchParams]);

  if (isFetchingFilters || isLoadingDashboard)
    return <BaseLoader h="100vh" size="lg" />;

  return (
    <Container bg="gray.50">
      <TopBar
        title={t("reports_dashboard.title")}
        description={t("reports_dashboard.description")}
        props={{
          flexDir: "column",
          alignItems: "start",
          justifyContent: "start",
          justifyItems: "start",
          width: "100%",
        }}>
        <VStack
          flexDir={{ base: "column", md: "row" }}
          w="100%"
          mt="2"
          mb="0"
          p={5}
          borderRadius="10px"
          boxShadow="0px 4px 24px 0px #1018280D"
          bg="white">
          <Text display={{ base: "none", md: "block" }} fontWeight="semibold">
            {t("filters.filters")}:
          </Text>
          {/*  */}
          <HStack
            w="100%"
            alignItems="start"
            flexWrap={{ base: "wrap", md: "nowrap" }}>
            {/* date range filter  */}
            <DateRangeFilter
              onApply={(range) => {
                setCustomRange({
                  start_date: range.startDate,
                  end_date: range.endDate,
                });
                setDatePreset(undefined);
              }}
              onReset={() => {
                setCustomRange({
                  start_date: "",
                  end_date: "",
                });
              }}
            />

            {/* clients filter: only the super admin is given clients to choose from */}
            {companiesOptions.length > 0 && (
              <BaseSelect
                fontWeight="semibold"
                loading={isFetchingDashboard}
                variant="subtle"
                size="sm"
                value={selectedCompanyValue}
                onValueChange={(event) => {
                  const selectedValue = event.value[0];
                  const nextCompanyId = selectedValue
                    ? Number(selectedValue)
                    : undefined;
                  setCompanyId(nextCompanyId);
                  setSiteId(undefined);
                }}
                placeholder={t("reports_dashboard.filters.all_clients")}
                options={[
                  {
                    label: t("reports_dashboard.filters.all_clients"),
                    value: "",
                  },
                  ...companiesOptions,
                ]}
                icon={<Icon as={SlLocationPin} size={"sm"} color={"gray.600"} />}
              />
            )}

            {/* sites filter */}
            <PermissionGuard permission="sites.view_list">
              <BaseSelect
                fontWeight="semibold"
                loading={isFetchingDashboard}
                variant="subtle"
                size="sm"
                value={selectedSiteValue}
                onValueChange={(event) => {
                  const selectedValue = event.value[0];
                  setSiteId(selectedValue ? Number(selectedValue) : undefined);
                }}
                placeholder={t("reports_dashboard.filters.all_sites")}
                options={[
                  {
                    label: t("reports_dashboard.filters.all_sites"),
                    value: "",
                  },
                  ...sitesOptions,
                ]}
                icon={
                  <Icon as={SlLocationPin} size={"sm"} color={"gray.600"} />
                }
              />
            </PermissionGuard>
          </HStack>
        </VStack>
      </TopBar>

      <DashboardOverview data={dashboardData} isLoading={isLoadingDashboard} />
      <ChartsOverview charts={dashboardData?.charts} />
      <RequestsTable recentActivity={dashboardData?.recent_activity} />
    </Container>
  );
}
