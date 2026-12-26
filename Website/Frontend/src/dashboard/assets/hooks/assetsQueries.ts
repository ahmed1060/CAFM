import { useQuery } from "@tanstack/react-query";
import assetsApi from "../api/assets.api";
import type { AxiosRequestConfig } from "axios";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import type {
  AssetsStatsType,
  AssetsType,
  CategoryType,
} from "../types/assets.types";
import assetCategoriesApi from "../api/assetCategories.api";
import { fetchAllPages, type PageResponse } from "@/core/api/allPages";

export function useGetAssetsTemplate(
  enabled = false,
  params: AxiosRequestConfig["params"],
) {
  return useQuery<GeneralResponseType<Blob>>({
    enabled,
    queryKey: ["assets-template", params],
    queryFn: () => assetsApi.getTemplate(params),
  });
}
export function useGetAssets(
  params: AxiosRequestConfig["params"],
  enabled = true,
) {
  return useQuery<GeneralResponseType<{ data: AssetsType[]; meta: MetaType }>>({
    enabled,
    queryKey: ["assets", params],
    queryFn: () => assetsApi.get("", params),
  });
}
export function useGetAssetById(id: string | number) {
  return useQuery<GeneralResponseType<{ data: AssetsType }>>({
    queryKey: ["assets", id],
    queryFn: () => assetsApi.get("/" + id),
  });
}

export function useGetAssetsStats(params: AxiosRequestConfig["params"]) {
  return useQuery<GeneralResponseType<{ data: AssetsStatsType }>>({
    queryKey: ["assets-stats", params],
    queryFn: () => assetsApi.get("/stats", params),
  });
}

export function useGetAssetCategories(
  params: AxiosRequestConfig["params"],
  enabled = true,
) {
  return useQuery<
    GeneralResponseType<{ data: CategoryType[]; meta: MetaType }>
  >({
    enabled,
    queryKey: ["asset-categories", params],
    queryFn: () => assetCategoriesApi.get("", params),
  });
}

/**
 * The ids of the categories used at every one of the chosen sites (CC-27); null while no site is
 * chosen or the list is loading.
 */
export function useSiteCategoryIds(siteIds: (string | number | null | undefined)[]) {
  const ids = siteIds.filter((id) => id !== null && id !== undefined && id !== "").map(String).sort();
  const { data, isLoading } = useGetAssetCategories({ site_ids: ids }, ids.length > 0);
  const rows = data?.data?.data;
  return {
    offered: ids.length > 0 && rows ? new Set(rows.map((category) => Number(category.id))) : null,
    isLoading: ids.length > 0 && isLoading,
  };
}

/** Every asset matching the filters, for a picker (all pages, not the first 100). */
export function useGetAllAssets(params: AxiosRequestConfig["params"], options = {}) {
  return useQuery<GeneralResponseType<{ data: AssetsType[]; meta: MetaType }>>({
    queryKey: ["assets", "all", params],
    queryFn: () =>
      fetchAllPages<AssetsType>((page) => assetsApi.get<PageResponse<AssetsType>>("", page), params) as Promise<
        GeneralResponseType<{ data: AssetsType[]; meta: MetaType }>
      >,
    ...options,
  });
}
