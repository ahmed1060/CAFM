import TopBar from "@/core/components/layout/pages/Topbar";
import { Container, VStack } from "@chakra-ui/react";
import { useEffect, useState } from "react";
import OpenPPMsOverview from "../components/OpenPPMsOverview";
import OpenPPMsFilters from "../components/OpenPPMsFilters";
import OpenPPMsTable from "../components/OpenPPMsTable";
import type { OpenPPMsFiltersType } from "../types/ppms.types";
import { useGetOpenPpms } from "../hooks/ppmsQueries";
import { useLocation, useParams, useSearchParams } from "react-router";
import { useTranslation } from "react-i18next";

export default function OpenPPMS() {
  const { id } = useParams();
  const location = useLocation();
  const { t } = useTranslation("ppms");
  const [filtersParams, setFiltersParams] = useSearchParams();

  const [_filters, setFilters] = useState<OpenPPMsFiltersType>({
    search_key: filtersParams.get("search_key") || "",
    status: filtersParams.get("status") || "",
    frequency: filtersParams.get("frequency") || "",
    site_id: filtersParams.get("site_id") || "",
    department_id: filtersParams.get("department_id") || "",
    service_class: filtersParams.get("service_class") || "",
    spare_part_class: filtersParams.get("spare_part_class") || "",
    start_date: filtersParams.get("start_date") || "",
    end_date: filtersParams.get("end_date") || "",
  });

  const [params, setParams] = useState({
    page: Number(filtersParams.get("page")) || 1,
    per_page: Number(filtersParams.get("per_page")) || 10,
  });

  const { data, isFetching } = useGetOpenPpms({ ...params, ..._filters });
  const items = data?.data?.data || [];
  const meta = data?.data?.meta;

  const handleFiltersChange = (newFilters: OpenPPMsFiltersType) => {
    setFilters(newFilters);
    setParams((prev) => ({ ...prev, page: 1 }));
  };

  const handleSearch = (value: string) => {
    setFilters((prev) => ({ ...prev, search_key: value }));
    setParams((prev) => ({ ...prev, page: 1 }));
  };

  const handlePageChange = (page: number) => {
    setParams((prev) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (pageSize: string) => {
    setParams((prev) => ({ ...prev, per_page: Number(pageSize) }));
  };

  useEffect(() => {
    if (id) {
      setFilters((prev) => ({ ...prev, site_id: id }));
    }
  }, [id]);

  useEffect(() => {
    const queryParams = new URLSearchParams();
    Object.entries(_filters).forEach(([key, value]) => {
      if (value) {
        queryParams.set(key, String(value));
      }
    });
    queryParams.set("page", String(params.page));
    queryParams.set("per_page", String(params.per_page));
    setFiltersParams(queryParams, { replace: true });
  }, [_filters, params]);

  // this will make us able to get filters from dashboard to open ppms
  const stateFilters = location.state?.filters;
  useEffect(() => {
    if (stateFilters) {
      setFilters((prev) => ({
        ...prev,
        ...stateFilters,
      }));
    }
  }, [location.state]);

  return (
    <Container>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("open_ppms_header.title")}
          description={t("open_ppms_header.description")}
        />
        <OpenPPMsOverview params={_filters} />
        <OpenPPMsFilters
          count={items.length}
          total={meta?.total || 0}
          onFiltersChange={handleFiltersChange}
          filters={_filters}
          isLoading={isFetching}
        />
        <OpenPPMsTable
          filters={_filters}
          items={items}
          isLoading={isFetching}
          total={meta?.total || 0}
          page={Number(meta?.current_page) || 1}
          pageSize={Number(params.per_page) || 10}
          onPageChange={handlePageChange}
          onPageSizeChange={handlePageSizeChange}
          onSearch={handleSearch}
        />
      </VStack>
    </Container>
  );
}
