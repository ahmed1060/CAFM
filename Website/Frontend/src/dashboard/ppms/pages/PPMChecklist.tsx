import TopBar from "@/core/components/layout/pages/Topbar";
import {
  Button,
  Container,
  VStack,
  HStack,
  Icon,
  Stack,
} from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import ChecklistOverview from "../components/ChecklistOverview";
import ChecklistFilters from "../components/ChecklistFilters";
import ChecklistTable from "../components/ChecklistTable";
import PPMNav from "../components/PPMNav";
import { useGetChecklists } from "../hooks/ppmsQueries";
import type { ChecklistFiltersType } from "../types/ppms.types";
import { useNavigate, useParams } from "react-router";
import ImportPpmChecklistsModal from "../components/ImportPpmChecklistsModal";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import { useExportPpmChecklists } from "../hooks/ppmsMutations";
import ImportMaintenanceTasksModal from "../components/ImportMaintenanceTasksModal";
import { usePermissions } from "@/core/hooks/usePermissions";
import { LuPlus } from "react-icons/lu";

export default function PPMChecklist() {
  const { checkPermission } = usePermissions();
  const { id } = useParams();
  const { t } = useTranslation("ppms");
  const [params, setParams] = useState<{
    page: number;
    per_page: number;
    site_id?: string;
  }>(() => ({
    page: 1,
    per_page: 10,
    ...(id ? { site_id: id } : {}),
  }));
  const [filters, setFilters] = useState<ChecklistFiltersType>({
    search_key: "",
    category_id: "",
    asset_id: "",
  });

  const { data, isFetching } = useGetChecklists({ ...params, ...filters });
  const meta = data?.data?.meta;
  const items = data?.data?.data || [];
  const { mutate: exportChecklists, isPending: isExporting } =
    useExportPpmChecklists();

  const navigate = useNavigate();
  const handleFiltersChange = (newFilters: ChecklistFiltersType) => {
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
    const exportParams: Partial<typeof params> & typeof filters = {
      ...params,
      ...filters,
    };
    delete exportParams.page;
    delete exportParams.per_page;

    exportChecklists(exportParams, {
      onSuccess: (response: { data: Blob }) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute(
          "download",
          `ppm_checklists_${new Date().getTime()}.xlsx`,
        );
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("checklist_header.title")}
          description={t("checklist_header.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />
        <ChecklistOverview />
        <PPMNav />
        <ChecklistFilters
          count={items.length}
          total={meta?.total || 0}
          onFiltersChange={handleFiltersChange}
        />
        <ChecklistTable
          items={items}
          isLoading={isFetching}
          total={meta?.total || 0}
          page={params.page}
          pageSize={params.per_page}
          tableHeadingSlot={
            <Stack
              flexDirection={{ base: "column", md: "row-reverse" }}
              justifyContent="space-between"
              alignItems={{ base: "center", md: "start" }}
              w="full">
              <HStack
                flexWrap="wrap"
                w="full"
                justifyContent={{ md: "flex-end", base: "center" }}>
                {checkPermission("ppm.create_plan") && (
                  <ImportPpmChecklistsModal
                    params={{ ...params, ...filters }}
                  />
                )}
                {checkPermission("ppm.create_plan") && checkPermission("ppm.export") && (
                  <ExportButton
                    loading={isExporting}
                    label={t("ppm_checklists.actions.export")}
                    onExport={handleExport}
                  />
                )}
                {checkPermission("ppm.create_plan") && (
                  <Button size="sm" onClick={() => navigate("add")}>
                    <Icon as={LuPlus} />
                    {t("actions.add_checklist")}
                  </Button>
                )}
              </HStack>
              {checkPermission("ppm.create_plan") && <ImportMaintenanceTasksModal />}
            </Stack>
          }
          onPageChange={handlePageChange}
          onPageSizeChange={handlePageSizeChange}
          onSearch={handleSearch}
        />
      </VStack>
    </Container>
  );
}
