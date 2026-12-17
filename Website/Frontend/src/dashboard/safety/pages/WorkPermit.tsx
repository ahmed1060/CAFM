import TopBar from "@/core/components/layout/pages/Topbar";
import { Container, VStack, Button, HStack } from "@chakra-ui/react";
import { useNavigate, useParams } from "react-router-dom";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import WorkPermitOverview from "../components/WorkPermitOverview";
import WorkPermitFilters from "../components/WorkPermitFilters";
import WorkPermitTable from "../components/WorkPermitTable";
import SubNav from "@/core/components/ui/navigation/SubNav";
import { LuPlus, LuShield, LuTriangleAlert } from "react-icons/lu";
import type { WorkPermitFiltersType } from "../types/safety.types";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useGetWorkPermits } from "../hooks/safetyQueries";
import ImportWorkPermitsModal from "../components/ImportWorkPermitsModal";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import { useExportWorkPermits } from "../hooks/safetyMutations";

export default function WorkPermit() {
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
  const [filters, setFilters] = useState<WorkPermitFiltersType>({
    search_key: "",
    category: "",
    site_id: "",
  });

  // route site id (when opened inside a site) always overrides the filter
  const queryParams = {
    ...params,
    ...filters,
    ...(id ? { site_id: id } : {}),
  };

  const { data: workPermitsData, isLoading } = useGetWorkPermits(queryParams);
  const { mutate: exportWorkPermits, isPending: isExporting } =
    useExportWorkPermits();

  //  handle filters change function
  const handleFiltersChange = (newFilters: WorkPermitFiltersType) => {
    setFilters(newFilters);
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
    const exportParams: Partial<typeof queryParams> = { ...queryParams };
    delete exportParams.page;
    delete exportParams.per_page;
    if (!exportParams.site_id) delete exportParams.site_id;

    exportWorkPermits(exportParams, {
      onSuccess: (response: { data: Blob }) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute(
          "download",
          `work_permits_${new Date().getTime()}.xlsx`,
        );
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
    navItems[0].to = `/sites/${id}/safety`;
    if (navItems[1]) navItems[1].to = `/sites/${id}/incidents`;
  }
  const totalItems = workPermitsData?.data?.meta?.total || 0;
  const currentItemsCount = workPermitsData?.data?.data?.length || 0;

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("work_permit.header.title")}
          description={t("work_permit.header.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />
        <WorkPermitOverview />
        <SubNav items={navItems} />
        <WorkPermitFilters
          count={currentItemsCount}
          total={totalItems}
          onFiltersChange={handleFiltersChange}
        />
        <WorkPermitTable
          items={workPermitsData?.data?.data || []}
          isLoading={isLoading}
          total={totalItems}
          page={params.page}
          pageSize={params.per_page}
          tableHeadingSlot={
            <HStack flexWrap="wrap" w="full" justifyContent="space-between">
              <HStack>
                {checkPermission("work_permits.import_bulk") && (
                  <ImportWorkPermitsModal
                    params={{
                      ...params,
                      ...(queryParams.site_id
                        ? { site_id: queryParams.site_id }
                        : {}),
                    }}
                  />
                )}
                {checkPermission("work_permits.import_bulk") && (
                  <ExportButton
                    loading={isExporting}
                    label={t("work_permit.actions.export")}
                    onExport={handleExport}
                  />
                )}
              </HStack>
              {checkPermission("work_permits.create") && (
                <Button
                  size="sm"
                  colorScheme="brand"
                  onClick={() => navigate("work-permits/create")}>
                  <LuPlus size={18} />
                  {t("create_work_permit.actions.create")}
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
