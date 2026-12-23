import { useQuery } from "@tanstack/react-query";
import sitesApi from "../api/sites.api";
import type { AxiosRequestConfig, AxiosResponse } from "axios";
import type { GeneralResponseType, MetaType } from "@/core/types/types";
import type { SiteType, FloorType, UnitType } from "../types/sites.types";
import { buildingsApi, floorsApi } from "@/dashboard/requests/api/requests.api";
import { fetchAllPages, type PageResponse } from "@/core/api/allPages";

export const useGetSites = (params: AxiosRequestConfig["params"] , options = {}) => {
  return useQuery<GeneralResponseType<{ data: SiteType[]; meta: MetaType }>>({
    queryKey: ["sites", params],
    queryFn: () => sitesApi.get("", params),
    ...options
  });
};
export const useGetSiteDetails = (
  id: string,
  params?: AxiosRequestConfig["params"],
) => {
  return useQuery<GeneralResponseType<{ data: SiteType }>>({
    queryKey: ["site-details", id, params],
    queryFn: () => sitesApi.get("/" + id, params),
  });
};

export function useGetFloors(
  buildingId?: string | number,
  params?: AxiosRequestConfig["params"],
  options?: { enabled?: boolean },
) {
  return useQuery<AxiosResponse<GeneralResponseType<FloorType[]>>>({
    queryKey: ["floors", buildingId, params],
    queryFn: () => buildingsApi.get(`/${buildingId}/floors`, params),
    enabled: !!buildingId && (options?.enabled ?? true),
  });
}

export function useGetUnitsByFloor(
  floorId?: string | number,
  params?: AxiosRequestConfig["params"],
  options?: { enabled?: boolean },
) {
  return useQuery<AxiosResponse<GeneralResponseType<UnitType[]>>>({
    queryKey: ["units", floorId, params],
    queryFn: () => floorsApi.get(`/${floorId}/units`, params),
    enabled: !!floorId && (options?.enabled ?? true),
  });
}

export function useGetUnitsByBuilding(
  buildingId?: string | number,
  params?: AxiosRequestConfig["params"],
) {
  return useQuery<AxiosResponse<GeneralResponseType<UnitType[]>>>({
    queryKey: ["units", buildingId, params],
    queryFn: () => buildingsApi.get(`/${buildingId}/units`, params),
    enabled: !!buildingId,
  });
}

/** Every compound the user can see, for a picker or a filter (all pages, not the first 100). */
export const useGetAllSites = (params: AxiosRequestConfig["params"], options = {}) => {
  return useQuery<GeneralResponseType<{ data: SiteType[]; meta: MetaType }>>({
    queryKey: ["sites", "all", params],
    queryFn: () =>
      fetchAllPages<SiteType>((page) => sitesApi.get<PageResponse<SiteType>>("", page), params) as Promise<
        GeneralResponseType<{ data: SiteType[]; meta: MetaType }>
      >,
    ...options,
  });
};
