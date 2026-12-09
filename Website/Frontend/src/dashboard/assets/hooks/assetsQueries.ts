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
  return useQuery<GeneralResponseType<AssetsStatsType>>({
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



