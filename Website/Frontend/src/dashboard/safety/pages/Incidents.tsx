import TopBar from "@/core/components/layout/pages/Topbar";
import { Container, VStack, Button, HStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import IncidentsOverview from "../components/IncidentsOverview";
import IncidentFilters from "../components/IncidentFilters";
import IncidentTable from "../components/IncidentTable";
import SubNav from "@/core/components/ui/navigation/SubNav";
import { LuPlus, LuShield, LuTriangleAlert } from "react-icons/lu";
import type { IncidentFiltersType } from "../types/safety.types";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useGetIncidents } from "../hooks/safetyQueries";
import ImportIncidentsModal from "../components/ImportIncidentsModal";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import { useExportIncidents } from "../hooks/safetyMutations";

export default function Incidents() {
  const { checkPermission } = usePermissions();
  const { id } = useParams();

  const { t } = useTranslation("safety");
  const navigate = useNavigate();
  const [params, setParams] = useState<{
    page: number;
    per_page: number;
    site_id?: string;
  }>(() => ({
    page: 1,
    per_page: 10,
    ...(id ? { site_id: id } : {}),
  }));
  const [filters, setFilters] = useState<IncidentFiltersType>({
    search_key: "",
    severity: "",
    status: "",
    classification: "",
    site_id: id || "",
  });

  useEffect(() => {
    if (id) {
      setParams((prev) => ({ ...prev, site_id: id, page: 1 }));
      setFilters((prev) => ({ ...prev, site_id: id }));
    }
  }, [id]);

  const queryParams = {
    ...params,
    ...filters,
    ...(id ? { site_id: id } : {}),
  };

  const { data: incidentsData, isLoading } = useGetIncidents(queryParams);
  const { mutate: exportIncidents, isPending: isExporting } =
    useExportIncidents();

  const handleFiltersChange = (newFilters: IncidentFiltersType) => {
    setFilters({
      ...newFilters,
      ...(id ? { site_id: id } : {}),
    });
    setParams((prev) => ({ ...prev, page: 1 }));
  };

  const handlePageChange = (page: number) => {
    setParams((prev) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (pageSize: string) => {
    setParams((prev) => ({ ...prev, per_page: Number(pageSize), page: 1 }));
  };

  const handleSearch = (value: string) => {
    setFilters((prev) => ({ ...prev, search_key: value }));
    setParams((prev) => ({ ...prev, page: 1 }));
  };

  const handleExport = () => {
    const exportParams: Partial<typeof params> & typeof filters = {
      ...params,
      ...filters,
      ...(id ? { site_id: id } : {}),
    };
    delete exportParams.page;
    delete exportParams.per_page;
    if (!exportParams.site_id) {
      delete exportParams.site_id;
    }

    exportIncidents(exportParams, {
      onSuccess: (response: { data: Blob }) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `incidents_${new Date().getTime()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  const navItems = [
    {
      label: t("work_permit.header.title"),
      to: "/safety",
      icon: LuShield,
      permission: "work_permits.view_list" as const,
    },
    {
      label: t("work_permit.header.incidents"),
      to: "/safety/incidents",
      icon: LuTriangleAlert,
      permission: "incidents.view_list" as const,
    },
  ].filter((item) => !item.permission || checkPermission(item.permission));

  if (id) {
    if (navItems[0]) navItems[0].to = `/sites/${id}/safety`;
    if (navItems[1]) navItems[1].to = `/sites/${id}/incidents`;
  }

  const totalItems = incidentsData?.data?.meta?.total || 0;
  const currentItemsCount = incidentsData?.data?.data?.length || 0;

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("incidents.header.title")}
          description={t("incidents.header.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />
        <IncidentsOverview siteId={id || filters.site_id} />
        <SubNav items={navItems} />
        <IncidentFilters
          count={currentItemsCount}
          total={totalItems}
          onFiltersChange={handleFiltersChange}
        />
        <IncidentTable
          items={incidentsData?.data?.data || []}
          isLoading={isLoading}
          total={totalItems}
          page={params.page}
          pageSize={params.per_page}
          tableHeadingSlot={
            <HStack flexWrap="wrap" w="full" justifyContent="space-between">
              <HStack>
                {checkPermission("incidents.import_bulk") && (
                  <ImportIncidentsModal params={queryParams} />
                )}
                {checkPermission("incidents.import_bulk") && (
                  <ExportButton
                    loading={isExporting}
                    label={t("incidents.actions.export")}
                    onExport={handleExport}
                  />
                )}
              </HStack>
              {checkPermission("incidents.create") && (
                <Button
                  size="sm"
                  colorScheme="brand"
                  onClick={() => navigate("/safety/incidents/report")}>
                  <LuPlus size={18} />
                  {t("report_incident.title")}
                </Button>
              )}
            </HStack>
          }
          onPageChange={handlePageChange}
          onPageSizeChange={handlePageSizeChange}
          onSearch={handleSearch}
        />
      </VStack>
    </Container>
  );
}
