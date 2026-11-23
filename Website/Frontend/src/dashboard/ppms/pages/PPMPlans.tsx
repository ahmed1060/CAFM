import TopBar from "@/core/components/layout/pages/Topbar";
import { Container, VStack, HStack, Button, Icon } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Link, useParams } from "react-router";
import PPMsOverview from "../components/PPMsOverview";
import PPMsTable from "../components/PPMsTable";
import PPMsFilters from "../components/PPMsFilters";
import { useGetPpms } from "../hooks/ppmsQueries";
import type { OpenPPMsFiltersType } from "../types/ppms.types";
import PPMNav from "../components/PPMNav";
import { LuPlus } from "react-icons/lu";

import { usePermissions } from "@/core/hooks/usePermissions";

import ImportPpmPlansModal from "../components/ImportPpmPlansModal";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import { useExportPpmPlans } from "../hooks/ppmsMutations";

export default function PPMPlans() {
  const { checkPermission } = usePermissions();
  const { id } = useParams();
  const { t } = useTranslation("ppms");
  const [params, setParams] = useState({ page: 1, per_page: 10 });
  const [filters, setFilters] = useState<OpenPPMsFiltersType>({
    search_key: "",
    status: "",
    frequency: "",
    site_id: id || "",
    service_class: "",
  });

  const { data, isFetching } = useGetPpms({ ...params, ...filters });
  const items = data?.data?.data || [];
  const meta = data?.data?.meta;
  const { mutate: exportPpmPlans, isPending: isExporting } =
    useExportPpmPlans();

  const handleExportData = () => {
    const exportParams: Partial<typeof params> & typeof filters = {
      ...params,
      ...filters,
    };
    delete exportParams.page;
    delete exportParams.per_page;

    exportPpmPlans(exportParams, {
      onSuccess: (response: { data: Blob }) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));

        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `ppm_plans_${new Date().getTime()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  const handlePageChange = (page: number) => {
    setParams((prev) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (pageSize: string) => {
    setParams((prev) => ({ ...prev, per_page: Number(pageSize), page: 1 }));
  };

  const handleFiltersChange = (newFilters: OpenPPMsFiltersType) => {
    setFilters(newFilters);
    setParams((prev) => ({ ...prev, page: 1 }));
  };

  const handleSearch = (value: string) => {
    setFilters((prev) => ({ ...prev, search_key: value }));
    setParams((prev) => ({ ...prev, page: 1 }));
  };

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
        />
        <PPMsOverview />
        <PPMNav />
        <PPMsFilters
          count={items.length}
          total={meta?.total || 0}
          onFiltersChange={handleFiltersChange}
        />
        <PPMsTable
          items={items}
          isLoading={isFetching}
          total={meta?.total || 0}
          page={params.page}
          pageSize={params.per_page}
          onPageChange={handlePageChange}
          onPageSizeChange={handlePageSizeChange}
          onSearch={handleSearch}
          tableHeadingSlot={
            <HStack justifyContent="space-between" w="full" gap="2">
              <HStack>
                {checkPermission("ppm.create_plan") && (
                  <ImportPpmPlansModal params={{ ...params, ...filters }} />
                )}
                {checkPermission("ppm.create_plan") && (
                  <ExportButton
                    loading={isExporting}
                    label={t("ppm_plans.actions.export")}
                    onExport={handleExportData}
                  />
                )}
              </HStack>
              {checkPermission("ppm.create_plan") && (
                <Link to="add">
                  <Button size="sm">
                    <Icon as={LuPlus} />
                    {t("actions.add_plan")}
                  </Button>
                </Link>
              )}
            </HStack>
          }
        />
      </VStack>
    </Container>
  );
}
