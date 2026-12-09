import TopBar from "@/core/components/layout/pages/Topbar";
import { Container, VStack } from "@chakra-ui/react";
import AssetsOverview from "../components/AssetsOverview";
import AssetsFilters from "../components/AssetsFilters";
import AssetsTable from "../components/AssetsTable";
import { useGetAssets } from "../hooks/assetsQueries";
import { useEffect, useState } from "react";
import type { AssetsFiltersType } from "../types/assets.types";
import { useLocation, useParams, useSearchParams } from "react-router";
import { useTranslation } from "react-i18next";

export default function Assets() {
  const [filtersParams, setFiltersParams] = useSearchParams();
  const { t } = useTranslation("assets");
  const [params, setParams] = useState<AssetsFiltersType>({
    page: Number(filtersParams.get("page")) || 1,
    per_page: Number(filtersParams.get("per_page")) || 10,
    search_key: filtersParams.get("search_key") || "",
    category_id: filtersParams.get("category_id") || "",
    sub_category_id: filtersParams.get("sub_category_id") || "",
    type_id: filtersParams.get("type_id") || "",
    site_id: filtersParams.get("site_id") || "",
    status: filtersParams.get("status") || "",
    company_id: filtersParams.get("company_id") || "",
    // V7 / CAFM Industrial (S1)
    asset_domain: filtersParams.get("asset_domain") || "",
    production_line_id: filtersParams.get("production_line_id") || "",
  });
  const { id } = useParams();
  const { data, isFetching } = useGetAssets(params);

  const assets = data?.data?.data || [];
  const assetsMeta = data?.data?.meta;
  const location = useLocation();

  const handleFilters = (value: AssetsFiltersType) => {
    setParams((prev) => ({ ...prev, ...value }));
  };

  // const handleAssetsSearch = (val: string) => {
  //   setParams((prev) => ({ ...prev, search_key: val }));
  // };

  useEffect(() => {
    if (id) {
      setParams((prev) => ({ ...prev, site_id: id }));
    }
  }, [id]);

  useEffect(() => {
    const queryParams = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
      if (value) {
        queryParams.set(key, value);
      }
    });
    setFiltersParams(queryParams, { replace: true });
  }, [params]);

  // this use effect is to apply filters from dashboard overview
  const stateFilters = location.state?.filters;
  useEffect(() => {
    if (stateFilters) {
      setParams((prev) => ({
        ...prev,
        ...stateFilters,
      }));
    }
  }, [location.state]);

  return (
    <Container fluid>
      <VStack alignItems="stretch">
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
        />
        <AssetsOverview params={params} />
        <AssetsFilters
          count={assets.length || 0}
          total={assetsMeta?.total || 0}
          onFiltersChange={handleFilters}
          filters={stateFilters}
        />
        <AssetsTable
          items={assets}
          isLoading={isFetching}
          total={assetsMeta?.total || assets.length}
          page={params.page || 1}
          pageSize={params.per_page || 10}
          params={params}
          onPageChange={(page) => setParams((prev) => ({ ...prev, page }))}
          onPageSizeChange={(value) =>
            setParams((prev) => ({ ...prev, per_page: Number(value) }))
          }
        />
      </VStack>
    </Container>
  );
}
